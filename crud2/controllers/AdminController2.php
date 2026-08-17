<?php

namespace app\controllers;

use Yii;
use yii\web\Controller;
use yii\web\Response;
use yii\filters\VerbFilter;
use yii\web\UploadedFile;
use app\models\Category;
use app\models\SubCategory;
use app\models\Product;
use yii\helpers\ArrayHelper;

class AdminController extends Controller
{
    public $layout = 'admin';

    public function behaviors()
    {
        return [
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'delete-category' => ['POST'],
                    'delete-sub-category' => ['POST'],
                    'delete-product'  => ['POST'],
                ],
            ],
        ];
    }

    /* ================= DASHBOARD ================= */

    public function actionIndex()
    {
        $categoryCount = Category::find()->count();
        $subCategoryCount = SubCategory::find()->count();
        $productCount  = Product::find()->count();

        return $this->render('index', compact('categoryCount', 'subCategoryCount', 'productCount'));
    }

    /* ================= CATEGORY ================= */

    public function actionCategory()
    {
        $categories = Category::find()->orderBy(['id' => SORT_ASC])->all();
        return $this->render('category', compact('categories'));
    }

    public function actionCreateCategory()
    {
        $model = new Category();

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            Yii::$app->session->setFlash('success', 'Category created successfully.');
            return $this->redirect(['category']);
        }

        return $this->render('category-form', compact('model'));
    }

    public function actionUpdateCategory($id)
    {
        $model = Category::findOne($id);

        if (!$model) {
            Yii::$app->session->setFlash('error', 'Category not found.');
            return $this->redirect(['category']);
        }

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            Yii::$app->session->setFlash('success', 'Category updated successfully.');
            return $this->redirect(['category']);
        }

        return $this->render('category-form', compact('model'));
    }

    public function actionDeleteCategory()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $id = Yii::$app->request->post('id');
        $model = Category::findOne($id);

        if ($model && $model->delete()) {
            return ['success' => true, 'message' => 'Category deleted successfully.'];
        }

        return ['success' => false, 'message' => 'Failed to delete category.'];
    }

    /* ================= SUB CATEGORY ================= */

    public function actionSubCategory()
    {
        $subCategories = SubCategory::find()->with('category')->orderBy(['id' => SORT_ASC])->all();
        return $this->render('sub-category', compact('subCategories'));
    }

    public function actionCreateSubCategory()
    {
        $model = new SubCategory();
        $categories = Category::find()->orderBy(['name' => SORT_ASC])->all();

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            Yii::$app->session->setFlash('success', 'Sub Category created successfully.');
            return $this->redirect(['sub-category']);
        }

        return $this->render('sub-category-form', compact('model', 'categories'));
    }

    public function actionUpdateSubCategory($id)
    {
        $model = SubCategory::findOne($id);
        $categories = Category::find()->orderBy(['name' => SORT_ASC])->all();

        if (!$model) {
            Yii::$app->session->setFlash('error', 'Sub Category not found.');
            return $this->redirect(['sub-category']);
        }

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            Yii::$app->session->setFlash('success', 'Sub Category updated successfully.');
            return $this->redirect(['sub-category']);
        }

        return $this->render('sub-category-form', compact('model', 'categories'));
    }

    public function actionDeleteSubCategory()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $id = Yii::$app->request->post('id');
        $model = SubCategory::findOne($id);

        if ($model && $model->delete()) {
            return ['success' => true, 'message' => 'Sub Category deleted successfully.'];
        }

        return ['success' => false, 'message' => 'Failed to delete sub category.'];
    }

    /* ================= PRODUCT ================= */

    public function actionProduct()
    {
        $products = Product::find()->with(['category', 'subCategory'])->orderBy(['id' => SORT_ASC])->all();

        return $this->render('product', [
            'products' => $products,
        ]);
    }

    public function actionCreateProduct()
    {
        $model = new Product();
        $categories = ArrayHelper::map(Category::find()->orderBy(['name' => SORT_ASC])->all(), 'id', 'name');
        $subCategories = [];

        if ($model->load(Yii::$app->request->post())) {
            $model->imageFile = \yii\web\UploadedFile::getInstances($model, 'imageFile');

            $uploadedImages = [];

            if ($model->imageFile) {
                $uploadPath = Yii::getAlias('@webroot/uploads/products/');

                if (!file_exists($uploadPath)) {
                    mkdir($uploadPath, 0777, true);
                }

                foreach ($model->imageFile as $file) {
                    $fileName = uniqid() . '_' . time() . '.' . $file->extension;
                    $filePath = $uploadPath . $fileName;

                    if ($file->saveAs($filePath)) {
                        $uploadedImages[] = $fileName;
                    }
                }

                if (!empty($uploadedImages)) {
                    $model->image = implode(',', $uploadedImages);
                }
            }

            $model->imageFile = null;

            if ($model->save()) {
                Yii::$app->session->setFlash('success', 'Product created successfully.');
                return $this->redirect(['admin/product']);
            } else {
                Yii::$app->session->setFlash('error', 'Failed to create product: ' . implode(', ', $model->getFirstErrors()));
            }
        }

        return $this->render('product-form', [
            'model' => $model,
            'categories' => $categories,
            'subCategories' => $subCategories,
        ]);
    }

    public function actionUpdateProduct($id)
    {
        $model = Product::findOne($id);

        if (!$model) {
            throw new \yii\web\NotFoundHttpException('Product not found.');
        }

        $categories = ArrayHelper::map(Category::find()->orderBy(['name' => SORT_ASC])->all(), 'id', 'name');
        $subCategories = $model->category_id
            ? SubCategory::find()->where(['category_id' => $model->category_id])->orderBy(['name' => SORT_ASC])->all()
            : [];

        if ($model->load(Yii::$app->request->post())) {
            $existingImages = Yii::$app->request->post('existing_images', '');
            $existingImagesArray = array_filter(explode(',', $existingImages));

            $model->imageFile = \yii\web\UploadedFile::getInstances($model, 'imageFile');
            $uploadedImages = [];

            if ($model->imageFile) {
                $uploadPath = Yii::getAlias('@webroot/uploads/products/');

                if (!file_exists($uploadPath)) {
                    mkdir($uploadPath, 0777, true);
                }

                foreach ($model->imageFile as $file) {
                    $fileName = uniqid() . '_' . time() . '.' . $file->extension;
                    $filePath = $uploadPath . $fileName;

                    if ($file->saveAs($filePath)) {
                        $uploadedImages[] = $fileName;
                    }
                }
            }

            $allImages = array_merge($existingImagesArray, $uploadedImages);
            $model->image = !empty($allImages) ? implode(',', $allImages) : null;

            $model->imageFile = null;

            if ($model->save()) {
                Yii::$app->session->setFlash('success', 'Product updated successfully.');
                return $this->redirect(['admin/product']);
            } else {
                Yii::$app->session->setFlash('error', 'Failed to update product: ' . implode(', ', $model->getFirstErrors()));
            }
        }

        return $this->render('product-form', [
            'model' => $model,
            'categories' => $categories,
            'subCategories' => $subCategories,
        ]);
    }

    // Add new action to get subcategories by category
    public function actionGetSubCategories($id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $subCategories = SubCategory::find()
            ->where(['category_id' => $id])
            ->orderBy(['name' => SORT_ASC])
            ->all();

        return array_map(function ($subCategory) {
            return ['id' => $subCategory->id, 'name' => $subCategory->name];
        }, $subCategories);
    }

    public function actionDeleteProduct()
    {
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        if (Yii::$app->request->isPost) {
            $id = Yii::$app->request->post('id');
            $model = Product::findOne($id);

            if ($model) {
                if ($model->image) {
                    $images = explode(',', $model->image);
                    foreach ($images as $img) {
                        $filePath = Yii::getAlias('@webroot/uploads/products/') . trim($img);
                        if (file_exists($filePath)) {
                            unlink($filePath);
                        }
                    }
                }

                if ($model->delete()) {
                    return [
                        'success' => true,
                        'message' => 'Product deleted successfully.'
                    ];
                }
            }

            return [
                'success' => false,
                'message' => 'Failed to delete product.'
            ];
        }

        return [
            'success' => false,
            'message' => 'Invalid request.'
        ];
    }

    /* ================= HELPERS ================= */

    private function handleImageUpload(Product $model)
    {
        $files = UploadedFile::getInstancesByName('Product[imageFiles]');
        if (empty($files)) {
            return;
        }

        $uploadPath = Yii::getAlias('@webroot/uploads/products/');
        if (!is_dir($uploadPath)) {
            mkdir($uploadPath, 0777, true);
        }

        $imageNames = [];

        foreach ($files as $file) {
            if ($file->error === UPLOAD_ERR_OK) {
                $name = uniqid() . '.' . $file->extension;
                if ($file->saveAs($uploadPath . $name)) {
                    $imageNames[] = $name;
                }
            }
        }

        if ($imageNames) {
            $model->image = implode(',', $imageNames);
        }
    }
}
