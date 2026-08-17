<?php

namespace app\controllers;

use Yii;
use app\models\User;
use SebastianBergmann\Environment\Console;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\data\Pagination;
use yii\web\Response;
use yii\web\UploadedFile;

class UserController extends Controller
{
    public function actionExportPdf($id)
    {
        $model = User::findOne($id);

        if (!$model) {
            throw new NotFoundHttpException('User not found.');
        }

        // Prepare hobbies
        $hobbies = is_array($model->hobbies)
            ? implode(', ', $model->hobbies)
            : $model->hobbies;

        // Prepare photo
        $photoHtml = 'No photo available';
        if ($model->photo) {
            $photoPath = Yii::getAlias('@webroot/uploads/photos/' . $model->photo);
            if (file_exists($photoPath)) {

                // mPDF requires forward slashes
                $photoPath = str_replace('\\', '/', $photoPath);

                $photoHtml = '<img src="' . $photoPath . '" class="profile-photo">';
            }
        }



        // HTML for PDF
        $html = '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <style>
            body { font-family: Arial, sans-serif; padding: 20px; }
            h1 { color: #007bff; margin: 0; padding: 0; border: none; }
            table { width: 100%; border-collapse: collapse; margin-top: 20px; }
            td { padding: 12px; border-bottom: 1px solid #ddd; }
            td:first-child { font-weight: bold; width: 30%; color: #555; }
            .photo-section { text-align: center; margin-top: 20px; }
            .profile-photo { 
                width: 180px; 
                height: 180px; 
                border-radius: 20px; 
                object-fit: cover; 
                border: 2px solid #007bff;
                display: block;
            }
        </style>
    </head>
    <body>
       <table width="100%" style="margin-bottom: 15px; border: none;">
    <tr>
        <td style="text-align: left; vertical-align: middle; border: none;">
            <h1 style="margin: 0; border: none; padding: 0;">
                Employee Details
            </h1>
        </td>

        <td style="text-align: right; vertical-align: middle; width: 90px; border: none;">
            ' . $photoHtml . '
        </td>
    </tr>
</table>

        <div style="border-bottom: 3px solid #007bff; margin-bottom: 20px;"></div>
        <table>
            <tr><td>Full Name</td><td>' . htmlspecialchars($model->name) . '</td></tr>
            <tr><td>Email</td><td>' . htmlspecialchars($model->email) . '</td></tr>
            <tr><td>Mobile No</td><td>' . htmlspecialchars($model->mobile_no) . '</td></tr>
            <tr><td>Gender</td><td>' . htmlspecialchars(ucfirst($model->gender)) . '</td></tr>
            <tr><td>Hobbies</td><td>' . htmlspecialchars($hobbies ?: 'None') . '</td></tr>
        </table>

       
    </body>
    </html>';

        // Create PDF
        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'margin_left' => 15,
            'margin_right' => 15,
            'margin_top' => 15,
            'margin_bottom' => 15,
        ]);

        $mpdf->WriteHTML($html);

        // File name (safe)
        $fileName = 'Employee_' . $model->id . '.pdf';

        // Force direct download (NO new tab)
        Yii::$app->response->headers->set(
            'Content-Disposition',
            'attachment; filename="' . $fileName . '"'
        );

        return Yii::$app->response->sendContentAsFile(
            $mpdf->Output('', 'S'),
            $fileName,
            [
                'mimeType' => 'application/pdf',
                'inline' => false, // 🔥 THIS is the key
            ]
        );
    }


    public function actionCreate()
    {
        $model = new User();
        $model->scenario = 'create';

        $model->on(User::EVENT_USER_CREATED, function () use ($model) {
            Yii::info("User CREATED: ID {$model->id}", 'user');
        });

        if ($model->load(Yii::$app->request->post())) {

            $model->documentFile = UploadedFile::getInstance($model, 'documentFile');
            $model->photoFile = UploadedFile::getInstance($model, 'photoFile');

            $transaction = Yii::$app->db->beginTransaction();

            try {
                if (!$model->save()) {
                    throw new \Exception('Validation failed');
                }

                // Upload document
                if ($model->documentFile) {
                    $docPath = 'uploads/documents/';
                    if (!is_dir($docPath)) {
                        mkdir($docPath, 0777, true);
                    }
                    $docFileName = $model->id . '_' . time() . '.' . $model->documentFile->extension;
                    $model->documentFile->saveAs($docPath . $docFileName);
                    $model->document = $docFileName;
                }

                // Upload photo
                if ($model->photoFile) {
                    $photoPath = 'uploads/photos/';
                    if (!is_dir($photoPath)) {
                        mkdir($photoPath, 0777, true);
                    }
                    $photoFileName = $model->id . '_' . time() . '.' . $model->photoFile->extension;
                    $model->photoFile->saveAs($photoPath . $photoFileName);
                    $model->photo = $photoFileName;
                }

                // Update model if files were uploaded
                if ($model->document || $model->photo) {
                    $model->save(false);
                }

                $transaction->commit();
                Yii::$app->session->setFlash('success', 'User created successfully!');
                return $this->redirect(['index']);
            } catch (\Throwable $e) {
                $transaction->rollBack();
                Yii::error($e->getMessage(), 'user');
                Yii::$app->session->setFlash('error', 'Failed to create user.');
            }
        }

        return $this->render('create', ['model' => $model]);
    }

    public function actionIndex()
    {
        $users = User::find()
            ->orderBy(['id' => SORT_ASC])
            ->all();

        return $this->render('index', compact('users'));
    }


    public function actionUpdate($id)
    {
        $model = User::findOne($id);

        if (!$model) {
            throw new NotFoundHttpException('User not found.');
        }

        $model->scenario = 'update';

        $model->on(User::EVENT_USER_UPDATED, function () use ($model) {
            Yii::info("User UPDATED: ID {$model->id}", 'user');
        });

        if ($model->load(Yii::$app->request->post())) {

            $model->documentFile = UploadedFile::getInstance($model, 'documentFile');
            $model->photoFile = UploadedFile::getInstance($model, 'photoFile');

            $transaction = Yii::$app->db->beginTransaction();

            try {
                if (!$model->save()) {
                    throw new \Exception('Validation failed');
                }

                // Upload document
                if ($model->documentFile) {
                    $docPath = 'uploads/documents/';
                    if (!is_dir($docPath)) {
                        mkdir($docPath, 0777, true);
                    }
                    // Delete old document
                    if ($model->document && file_exists($docPath . $model->document)) {
                        unlink($docPath . $model->document);
                    }
                    $docFileName = $model->id . '_' . time() . '.' . $model->documentFile->extension;
                    $model->documentFile->saveAs($docPath . $docFileName);
                    $model->document = $docFileName;
                }

                // Upload photo
                if ($model->photoFile) {
                    $photoPath = 'uploads/photos/';
                    if (!is_dir($photoPath)) {
                        mkdir($photoPath, 0777, true);
                    }
                    // Delete old photo
                    if ($model->photo && file_exists($photoPath . $model->photo)) {
                        unlink($photoPath . $model->photo);
                    }
                    $photoFileName = $model->id . '_' . time() . '.' . $model->photoFile->extension;
                    $model->photoFile->saveAs($photoPath . $photoFileName);
                    $model->photo = $photoFileName;
                }

                // Update model if files were uploaded
                if ($model->document || $model->photo) {
                    $model->save(false);
                }

                // Future DB updates can go here
                $transaction->commit();

                Yii::$app->session->setFlash('success', 'User updated successfully!');
                return $this->redirect(['index']);
            } catch (\Throwable $e) {
                $transaction->rollBack();
                Yii::error($e->getMessage(), 'user');
                Yii::$app->session->setFlash('error', 'Failed to update user.');
            }
        }

        return $this->render('update', ['model' => $model]);
    }

    public function actionDelete($id)
    {
        $model = User::findOne($id);

        if (!$model) {
            Yii::$app->session->setFlash('error', 'User not found.');
            return $this->redirect(['index']);
        }

        $model->on(User::EVENT_USER_DELETED, function () use ($model) {
            Yii::info("User DELETED: ID {$model->id}", 'user');
        });

        if ($model->delete()) {
            Yii::$app->session->setFlash('success', 'User deleted successfully!');
        } else {
            Yii::$app->session->setFlash('error', 'Failed to delete user.');
        }

        return $this->redirect(['index']);
    }
}
