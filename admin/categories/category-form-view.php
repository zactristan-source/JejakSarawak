<?php
/**
 * JejakSarawak - Shared Category Form
 * Owner: Member 5
 *
 * Used by the create and edit category pages.
 */

if (
    !isset($adminEscape, $adminCategoryFormMode)
    || !in_array(
        $adminCategoryFormMode,
        ['create', 'edit'],
        true
    )
) {
    http_response_code(404);
    exit;
}

$isEditing = $adminCategoryFormMode === 'edit';

$formTitle = $isEditing
    ? 'Edit Category'
    : 'Add Category';

$submitLabel = $isEditing
    ? 'Save Changes'
    : 'Create Category';

$adminCategoryFormName = $adminCategoryFormName ?? '';
$adminCategoryFormError = $adminCategoryFormError ?? null;
$adminCategoryInteractive = $adminCategoryInteractive ?? false;

// An interactive form must receive a CSRF token.

if (
    $adminCategoryInteractive
    && (
        empty($adminCategoryCsrfName)
        || empty($adminCategoryCsrfToken)
    )
) {
    throw new LogicException('CSRF token is required.');
}
?>

<div class="admin-page-header">

    <h1 class="admin-page-title">
        <?= $adminEscape($formTitle) ?>
    </h1>

</div>

<section class="admin-panel">

    <form method="POST"
          class="admin-form">

        <?php if ($adminCategoryInteractive): ?>

            <input type="hidden"
                   name="<?= $adminEscape($adminCategoryCsrfName) ?>"
                   value="<?= $adminEscape($adminCategoryCsrfToken) ?>">

        <?php endif; ?>

        <div class="admin-form-group">

            <label for="category_name">
                Category Name
            </label>

            <input type="text"
                   id="category_name"
                   name="category_name"
                   class="admin-input"
                   maxlength="100"
                   value="<?= $adminEscape($adminCategoryFormName) ?>"
                   aria-invalid="<?= $adminCategoryFormError !== null
                       ? 'true' : 'false' ?>"
                   aria-describedby="category_name_help<?= $adminCategoryFormError !== null
                       ? ' category_name_error' : '' ?>"
                   required
                   <?= !$adminCategoryInteractive ? 'disabled' : '' ?>>

            <span class="admin-form-help"
                  id="category_name_help">
                Maximum 100 characters.
            </span>

            <?php if ($adminCategoryFormError !== null): ?>

                <span class="admin-form-error"
                      id="category_name_error"
                      role="alert">

                    <?= $adminEscape($adminCategoryFormError) ?>

                </span>

            <?php endif; ?>

        </div>

        <div class="admin-form-actions">

            <button type="submit"
                    class="admin-btn admin-btn-primary"
                    <?= !$adminCategoryInteractive ? 'disabled' : '' ?>>

                <?= $adminEscape($submitLabel) ?>

            </button>

            <?php if ($adminCategoryInteractive): ?>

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