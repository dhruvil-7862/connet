<?php

namespace app\controllers;

use Yii;
use yii\web\Controller;
use yii\web\Response;
use yii\filters\VerbFilter;
use yii\filters\Cors;
use yii\web\UploadedFile;
use app\models\Category;
use app\models\SubCategory;
use app\models\Product;

class AdminController extends Controller
{
    public $layout = 'admin';

    /* IMPORTANT: disable CSRF for API */
    public $enableCsrfValidation = false;

    public function behaviors()
    {
        return [

            'corsFilter' => [
                'class' => Cors::class,
                'cors' => [
                    'Origin' => ['*'],
                    'Access-Control-Request-Method' => ['GET', 'POST', 'PUT', 'DELETE', 'OPTIONS'],
                    'Access-Control-Request-Headers' => ['*'],
                    'Access-Control-Allow-Credentials' => false,
                    'Access-Control-Max-Age' => 3600,
                ],
            ],

            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'delete-category' => ['POST'],
                    'delete-sub-category' => ['POST'],
                    'delete-product' => ['POST'],
                ],
            ],

        ];
    }

    public function beforeAction($action)
    {
        if (Yii::$app->request->method === 'OPTIONS') {
            Yii::$app->response->statusCode = 200;
            return false;
        }

        return parent::beforeAction($action);
    }

    /* ================= DASHBOARD ================= */

    public function actionDashboardData()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        return [
            'categoryCount' => Category::find()->count(),
            'subCategoryCount' => SubCategory::find()->count(),
            'productCount' => Product::find()->count(),
        ];
    }

    /* ================= CATEGORY ================= */

    public function actionCategories()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        return Category::find()
            ->orderBy(['id' => SORT_ASC])
            ->asArray()
            ->all();
    }

    public function actionCategory($id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $category = Category::findOne($id);

        if (!$category) {
            return [
                'success' => false,
                'message' => 'Category not found'
            ];
        }

        return $category->toArray();
    }

    public function actionCreateCategoryApi()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $model = new Category();
        $data = $this->getRequestData();

        if ($model->load($data, '') && $model->save()) {
            return [
                'success' => true,
                'data' => $model
            ];
        }

        return [
            'success' => false,
            'errors' => $model->errors
        ];
    }

    public function actionUpdateCategoryApi($id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $model = Category::findOne($id);

        if (!$model) {
            return [
                'success' => false,
                'message' => 'Category not found'
            ];
        }

        $data = $this->getRequestData();

        if ($model->load($data, '') && $model->save()) {
            return [
                'success' => true,
                'data' => $model
            ];
        }

        return [
            'success' => false,
            'errors' => $model->errors
        ];
    }

    public function actionDeleteCategory()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $id = $this->getRequestValue('id');

        $model = Category::findOne($id);

        if ($model && $model->delete()) {
            return ['success' => true];
        }

        return ['success' => false];
    }

    /* ================= SUB CATEGORY ================= */

    public function actionSubCategories()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        return SubCategory::find()
            ->with('category')
            ->asArray()
            ->all();
    }

    public function actionCreateSubCategoryApi()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $model = new SubCategory();
        $data = $this->getRequestData();

        if ($model->load($data, '') && $model->save()) {
            return ['success' => true];
        }

        return ['success' => false, 'errors' => $model->errors];
    }
    public function actionSubCategory($id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $subCategory = SubCategory::find()
            ->where(['id' => $id])
            ->with('category')
            ->asArray()
            ->one();

        if (!$subCategory) {
            return [
                'success' => false,
                'message' => 'SubCategory not found'
            ];
        }

        return $subCategory;
    }
    public function actionUpdateSubCategoryApi($id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $model = SubCategory::findOne($id);

        if (!$model) {
            return ['success' => false, 'message' => 'SubCategory not found'];
        }

        $data = $this->getRequestData();

        if ($model->load($data, '') && $model->save()) {
            return ['success' => true];
        }

        return ['success' => false, 'errors' => $model->errors];
    }

    public function actionDeleteSubCategory()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $id = $this->getRequestValue('id');

        $model = SubCategory::findOne($id);

        if ($model && $model->delete()) {
            return ['success' => true];
        }

        return ['success' => false];
    }

    /* ================= PRODUCTS ================= */
    public function actionProducts()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $products = Product::find()
            ->with(['category', 'subCategory'])
            ->asArray()
            ->all();

        return [
            'success' => true,
            'data' => $products
        ];
    }

    public function actionProduct($id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $product = Product::find()
            ->with(['category', 'subCategory'])
            ->where(['id' => $id])
            ->asArray()
            ->one();

        if (!$product) {
            return [
                'success' => false,
                'message' => 'Product not found'
            ];
        }

        return [
            'success' => true,
            'data' => $product
        ];
    }

    public function actionCreateProductApi()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $model = new Product();

        $data = $this->getRequestData();
        $model->load($data, '');

        // Accept common file keys from web and frontend clients.
        $model->imageFile = $this->getUploadedImages();

        $uploadedImages = [];

        if ($model->imageFile) {

            $uploadPath = Yii::getAlias('@webroot/uploads/products/');

            if (!file_exists($uploadPath)) {
                mkdir($uploadPath, 0777, true);
            }

            // Get filenames sent by frontend
            $filenames = [];
            if (isset($_POST['filenames'])) {
                $filenames = json_decode($_POST['filenames'], true) ?? [];
            }

            foreach ($model->imageFile as $key => $file) {

                // Sanitize final filename to avoid invalid/special-character path issues.
                $rawName = isset($filenames[$key])
                    ? (string)$filenames[$key]
                    : ($file->baseName . '.' . $file->extension);
                $fileName = $this->sanitizeUploadFileName($rawName);

                if ($file->saveAs($uploadPath . $fileName)) {
                    $uploadedImages[] = $fileName;
                }
            }

            if (!empty($uploadedImages)) {
                $model->image = implode(',', $uploadedImages);
            }
        }

        if ($model->save()) {
            return [
                'success' => true,
                'data' => $model
            ];
        }

        return [
            'success' => false,
            'errors' => $model->errors
        ];
    }

    public function actionUpdateProductApi($id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $model = Product::findOne($id);

        if (!$model) {
            return [
                'success' => false,
                'message' => 'Product not found'
            ];
        }

        $data = $this->getRequestData();
        $model->load($data, '');

        // Accept common file keys from web and frontend clients.
        $model->imageFile = $this->getUploadedImages();

        $uploadedImages = [];

        if ($model->imageFile) {

            $uploadPath = Yii::getAlias('@webroot/uploads/products/');

            if (!file_exists($uploadPath)) {
                mkdir($uploadPath, 0777, true);
            }

            // Get filenames sent by frontend
            $filenames = [];
            if (isset($_POST['filenames'])) {
                $filenames = json_decode($_POST['filenames'], true) ?? [];
            }

            foreach ($model->imageFile as $key => $file) {

                // Sanitize final filename to avoid invalid/special-character path issues.
                $rawName = isset($filenames[$key])
                    ? (string)$filenames[$key]
                    : ($file->baseName . '.' . $file->extension);
                $fileName = $this->sanitizeUploadFileName($rawName);

                if ($file->saveAs($uploadPath . $fileName)) {
                    $uploadedImages[] = $fileName;
                }
            }
        }

        // Preserve only selected existing images, then append newly uploaded ones.
        $existingRaw = (string)$this->getRequestValue('existing_images', '');
        if (trim($existingRaw) !== '') {
            $existingImages = array_filter(array_map('trim', explode(',', $existingRaw)));
        } else {
            $existingImages = $model->image ? array_filter(array_map('trim', explode(',', $model->image))) : [];
        }

        $allImages = array_values(array_unique(array_filter(array_merge($existingImages, $uploadedImages))));
        $model->image = !empty($allImages) ? implode(',', $allImages) : null;

        if ($model->save()) {
            return [
                'success' => true,
                'data' => $model
            ];
        }

        return [
            'success' => false,
            'errors' => $model->errors
        ];
    }

    public function actionDeleteProduct()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $id = $this->getRequestValue('id');

        $model = Product::findOne($id);

        if ($model) {

            if ($model->image) {

                $images = explode(',', $model->image);

                foreach ($images as $img) {

                    $file = Yii::getAlias('@webroot/uploads/products/') . trim($img);

                    if (file_exists($file)) {
                        unlink($file);
                    }
                }
            }

            if ($model->delete()) {
                return [
                    'success' => true
                ];
            }
        }

        return [
            'success' => false
        ];
    }
    /* ================= SUBCATEGORY BY CATEGORY ================= */

    public function actionGetSubCategories($id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        return SubCategory::find()
            ->where(['category_id' => $id])
            ->orderBy(['name' => SORT_ASC])
            ->asArray()
            ->all();
    }

    /* ================= REQUEST HELPERS ================= */

    private function getRequestData(): array
    {
        $bodyParams = Yii::$app->request->getBodyParams();

        if (!empty($bodyParams)) {
            return $bodyParams;
        }

        return Yii::$app->request->post();
    }

    private function getRequestValue(string $key, $default = null)
    {
        $data = $this->getRequestData();
        return $data[$key] ?? $default;
    }

    private function getUploadedImages(): array
    {
        $files = [];
        $keys = ['images[]', 'images', 'image[]', 'image'];

        foreach ($keys as $key) {
            $instances = UploadedFile::getInstancesByName($key);
            if (!empty($instances)) {
                $files = array_merge($files, $instances);
                continue;
            }

            $single = UploadedFile::getInstanceByName($key);
            if ($single instanceof UploadedFile) {
                $files[] = $single;
            }
        }

        return $files;
    }

    private function sanitizeUploadFileName(string $name): string
    {
        $clean = trim(str_replace(['\\', '/'], '-', $name));
        $ext = strtolower(pathinfo($clean, PATHINFO_EXTENSION));
        $base = pathinfo($clean, PATHINFO_FILENAME);

        $safeBase = preg_replace('/[^a-zA-Z0-9_-]+/', '-', (string)$base);
        $safeBase = trim((string)$safeBase, '-_');
        if ($safeBase === '') {
            $safeBase = 'image';
        }

        $prefix = date('YmdHis') . '-' . mt_rand(1000, 9999);
        return $ext !== ''
            ? $prefix . '-' . $safeBase . '.' . $ext
            : $prefix . '-' . $safeBase;
    }
}
