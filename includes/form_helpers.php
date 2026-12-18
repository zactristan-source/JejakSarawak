<?php
declare(strict_types=1);
/** Small form-rendering helpers so every form has identical, accessible markup. */

function render_flash(): void
{
    foreach (flash_get() as $f) {
        $cls = $f['type'] === 'success' ? 'alert-success' : 'alert-error';
        echo '<div class="alert ' . $cls . '" role="status">' . e($f['message']) . '</div>';
    }
}

function input_field(string $name, string $label, string $value, array $errors, array $o = []): void
{
    $type = $o['type'] ?? 'text';
    $id = 'f-' . $name;
    $err = $errors[$name] ?? '';
    echo '<div class="field' . (!empty($o['wide']) ? ' wide' : '') . '">';
    echo '<label for="' . e($id) . '">' . e($label) . '</label>';
    echo '<input id="' . e($id) . '" name="' . e($name) . '" type="' . e($type) . '"'
       . ' value="' . ($type === 'password' ? '' : e($value)) . '"'
       . (isset($o['maxlength']) ? ' maxlength="' . (int) $o['maxlength'] . '"' : '')
       . (isset($o['autocomplete']) ? ' autocomplete="' . e($o['autocomplete']) . '"' : '')
       . (isset($o['placeholder']) ? ' placeholder="' . e($o['placeholder']) . '"' : '')
       . (isset($o['inputmode']) ? ' inputmode="' . e($o['inputmode']) . '"' : '')
       . (!empty($o['readonly']) ? ' readonly' : '')
       . ' aria-describedby="err-' . e($name) . '"' . ($err ? ' aria-invalid="true"' : '') . '>';
    if (!empty($o['hint'])) echo '<p class="hint">' . e($o['hint']) . '</p>';
    echo '<p class="field-error" id="err-' . e($name) . '" role="alert"' . ($err ? '' : ' hidden') . '>' . e($err) . '</p>';
    echo '</div>';
}

function state_select(string $value, array $errors): void
{
    $err = $errors['state'] ?? '';
    echo '<div class="field"><label for="f-state">State</label>';
    echo '<select id="f-state" name="state" autocomplete="address-level1" aria-describedby="err-state"' . ($err ? ' aria-invalid="true"' : '') . '>';
    echo '<option value="">Select a state</option>';
    foreach (MY_STATES as $s) {
        echo '<option value="' . e($s) . '"' . ($s === $value ? ' selected' : '') . '>' . e($s) . '</option>';
    }
    echo '</select><p class="field-error" id="err-state" role="alert"' . ($err ? '' : ' hidden') . '>' . e($err) . '</p></div>';
}

function address_fields(array $v, array $errors): void
{
    input_field('phone', 'Contact number', $v['phone'] ?? '', $errors, ['type' => 'tel', 'autocomplete' => 'tel', 'placeholder' => '0123456789', 'maxlength' => 15, 'inputmode' => 'tel']);
    input_field('postcode', 'Postcode', $v['postcode'] ?? '', $errors, ['autocomplete' => 'postal-code', 'placeholder' => '94300', 'maxlength' => 5, 'inputmode' => 'numeric']);
    input_field('address', 'Delivery address', $v['address'] ?? '', $errors, ['wide' => true, 'autocomplete' => 'street-address', 'placeholder' => 'Lot 12, Jalan Muara Tuang', 'maxlength' => 200]);
    input_field('city', 'City', $v['city'] ?? '', $errors, ['autocomplete' => 'address-level2', 'maxlength' => 100]);
    state_select($v['state'] ?? '', $errors);
}

function password_checklist(): void
{
    echo '<ul class="pw-checklist" id="pw-checklist" aria-live="polite">'
       . '<li data-check="len">10–64 characters</li><li data-check="upper">Uppercase letter</li>'
       . '<li data-check="lower">Lowercase letter</li><li data-check="digit">Number</li>'
       . '<li data-check="special">Special character</li></ul>';
}
