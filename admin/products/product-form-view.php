<?php
/**
 * JejakSarawak - Shared Product Form
 * Owner: Member 5
 */

if (
    !isset(
        $adminEscape,
        $adminBaseUrl,
        $adminProductFormMode,
        $adminProductCategories
    )
    || !in_array(
        $adminProductFormMode,
        ['create', 'edit'],
        true
    )
) {
    http_response_code(404);
    exit;
}

$isEditing = $adminProductFormMode === 'edit';

$formTitle = $isEditing
    ? 'Edit Product'
    : 'Add Product';

$submitLabel = $isEditing
    ? 'Save Changes'
    : 'Create Product';

$adminProductInteractive =
    $adminProductInteractive ?? false;

$adminProductFormErrors =
    $adminProductFormErrors ?? [];

$values = array_replace(
    [
        'product_name' => '',
        'category_id' => '',
        'description' => '',
        'price' => '',
        'stock_quantity' => '0',
        'is_available' => true,
        'is_featured' => false
    ],
    $adminProductFormValues ?? []
);

$existingImage = $adminProductExistingImage ?? '';

$validExistingImage = preg_match(
    '~\Aassets/images/products/'
    . '(?:[a-z0-9_-]+/)*'
    . '[a-z0-9_.-]+\.(?:jpg|jpeg|png|webp)\z~i',
    $existingImage
) === 1;

if (
    $adminProductInteractive
    && (
        empty($adminProductCsrfName)
        || empty($adminProductCsrfToken)
    )
) {
    throw new LogicException('CSRF token is required.');
}

$disabled = $adminProductInteractive ? '' : 'disabled';

$showError = static function (string $field) use (
    $adminProductFormErrors,
    $adminEscape
): void {
    if (isset($adminProductFormErrors[$field])) {
        echo '<span class="admin-form-error" role="alert">'
            . $adminEscape($adminProductFormErrors[$field])
            . '</span>';
    }
};
?>

<div class="admin-page-header">

    <h1 class="admin-page-title">
        <?= $adminEscape($formTitle) ?>
    </h1>

</div>

<section class="admin-panel">

    <?php if (isset($adminProductFormErrors['general'])): ?>

        <div class="admin-alert admin-alert-error"
             role="alert">

            <?= $adminEscape(
                $adminProductFormErrors['general']
            ) ?>

        </div>

    <?php endif; ?>

    <form method="POST"
          enctype="multipart/form-data"
          class="admin-form">

        <?php if ($adminProductInteractive): ?>

            <input type="hidden"
                   name="<?= $adminEscape($adminProductCsrfName) ?>"
                   value="<?= $adminEscape($adminProductCsrfToken) ?>">

        <?php endif; ?>

        <!-- Product name -->

        <div class="admin-form-group">

            <label for="product_name">
                Product Name
            </label>

            <input type="text"
                   id="product_name"
                   name="product_name"
                   class="admin-input"
                   minlength="3"
                   maxlength="100"
                   value="<?= $adminEscape(
                       (string) $values['product_name']
                   ) ?>"
                   required
                   <?= $disabled ?>>

            <span class="admin-form-help">
                Between 3 and 100 characters.
            </span>

            <?php $showError('product_name'); ?>

        </div>

        <!-- Category -->

        <div class="admin-form-group">

            <label for="category_id">
                Category
            </label>

            <select id="category_id"
                    name="category_id"
                    class="admin-input"
                    required
                    <?= $disabled ?>>

                <option value="">
                    Select a category
                </option>

                <?php foreach (
                    $adminProductCategories as $category
                ): ?>

                    <option
                        value="<?= (int) $category['category_id'] ?>"
                        <?= (string) $values['category_id']
                            === (string) $category['category_id']
                            ? 'selected' : '' ?>>

                        <?= $adminEscape(
                            $category['category_name']
                        ) ?>

                    </option>

                <?php endforeach; ?>

            </select>

            <?php $showError('category_id'); ?>

        </div>

        <!-- Description -->

        <div class="admin-form-group">

            <label for="description">
                Product Description
            </label>

            <textarea id="description"
                      name="description"
                      class="admin-input admin-textarea"
                      minlength="20"
                      maxlength="1000"
                      required
                      <?= $disabled ?>><?= $adminEscape(
                          (string) $values['description']
                      ) ?></textarea>

            <span class="admin-form-help">
                Between 20 and 1000 characters.
            </span>

            <?php $showError('description'); ?>

        </div>

        <!-- Price -->

        <div class="admin-form-group">

            <label for="price">
                Price (RM)
            </label>

            <input type="number"
                   id="price"
                   name="price"
                   class="admin-input"
                   min="0.01"
                   max="99999.99"
                   step="0.01"
                   value="<?= $adminEscape(
                       (string) $values['price']
                   ) ?>"
                   required
                   <?= $disabled ?>>

            <span class="admin-form-help">
                RM0.01 to RM99,999.99.
            </span>

            <?php $showError('price'); ?>

        </div>

        <!-- Stock quantity -->

        <div class="admin-form-group">

            <label for="stock_quantity">
                Stock Quantity
            </label>

            <input type="number"
                   id="stock_quantity"
                   name="stock_quantity"
                   class="admin-input"
                   min="0"
                   max="9999"
                   step="1"
                   value="<?= $adminEscape(
                       (string) $values['stock_quantity']
                   ) ?>"
                   required
                   <?= $disabled ?>>

            <span class="admin-form-help">
                Whole number between 0 and 9999.
            </span>

            <?php $showError('stock_quantity'); ?>

        </div>

        <!-- Product image -->

        <div class="admin-form-group">

            <label for="product_image">
                Product Image
            </label>

            <?php if ($isEditing && $validExistingImage): ?>

                <p>Current image:</p>

                <img
                    src="<?= $adminEscape(
                        $adminBaseUrl . $existingImage
                    ) ?>"
                    class="admin-product-image"
                    alt="Current product image">

            <?php endif; ?>

            <input type="file"
                   id="product_image"
                   name="product_image"
                   class="admin-input"
                   accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                   <?= !$isEditing ? 'required' : '' ?>
                   <?= $disabled ?>>

            <span class="admin-form-help">
                JPG, PNG or WebP. Maximum file size: 2 MB.

                <?php if ($isEditing): ?>

                    Leave empty to retain the existing image.

                <?php endif; ?>

            </span>

            <?php $showError('product_image'); ?>

        </div>

        <!-- Availability -->

        <div class="admin-form-group">

            <label>

                <input type="checkbox"
                       name="is_available"
                       value="1"
                       <?= $values['is_available']
                           ? 'checked' : '' ?>
                       <?= $disabled ?>>

                Product Available

            </label>

            <span class="admin-form-help">
                Allow this product to be offered for purchase
                when stock is available.
            </span>

            <?php $showError('is_available'); ?>

        </div>

        <!-- Featured status -->

        <div class="admin-form-group">

            <label>

                <input type="checkbox"
                       name="is_featured"
                       value="1"
                       <?= $values['is_featured']
                           ? 'checked' : '' ?>
                       <?= $disabled ?>>

                Featured Product

            </label>

            <span class="admin-form-help">
                Include this product in the featured selection.
            </span>

            <?php $showError('is_featured'); ?>

        </div>

        <!-- Form actions -->

        <div class="admin-form-actions">

            <button type="submit"
                    class="admin-btn admin-btn-primary"
                    <?= $disabled ?>>

                <?= $adminEscape($submitLabel) ?>

            </button>

            <?php if ($adminProductInteractive): ?>

                <a href="index.php"
                   class="admin-btn admin-btn-secondary">
                    Cancel
                </a>

            <?php else: ?>

                <button type="button"
                        class="admin-btn admin-btn-secondary"
                        disabled>
                    Cancel
                </button>

            <?php endif; ?>

        </div>

    </form>

</section>