<?php
/**
 * Form rendering helpers. Labels always sit above their input, errors always
 * sit under the field they belong to, and every value is escaped here.
 */
declare(strict_types=1);

function nb_error_for(array $errors, string $name): string
{
    $msg = $errors[$name] ?? '';
    return is_string($msg) ? $msg : '';
}

function nb_field_class(array $errors, string $name): string
{
    return nb_error_for($errors, $name) !== '' ? 'field has-error' : 'field';
}

/** A <p> that JavaScript can fill in; hidden while empty. */
function nb_error_html(array $errors, string $name): string
{
    $msg = nb_error_for($errors, $name);
    return '<p class="field-error" data-error-for="' . e($name) . '" id="err-' . e($name) . '"'
        . ($msg === '' ? ' hidden' : '') . '>' . e($msg) . '</p>';
}

function nb_label_html(string $for, string $label, bool $required, bool $optional = false): string
{
    $html = '<label for="' . e($for) . '">' . e($label);
    if ($required) {
        $html .= ' <span class="req" aria-hidden="true">*</span>';
    } elseif ($optional) {
        $html .= ' <span class="optional">optional</span>';
    }
    return $html . '</label>';
}

function nb_help_html(array $opts): string
{
    return empty($opts['help']) ? '' : '<p class="field-help">' . e((string) $opts['help']) . '</p>';
}

/**
 * Text / number / date / email / password input.
 * $opts: required, optional, type, placeholder, help, autocomplete, min, max,
 *        pattern, inputmode, maxlength, readonly, data (array), class, attrs.
 */
function nb_input(array $errors, string $name, string $label, string $value, array $opts = []): string
{
    $id = 'field-' . $name;
    $required = !empty($opts['required']);
    $type = (string) ($opts['type'] ?? 'text');
    $attrs = [
        'type' => e($type),
        'id' => e($id),
        'name' => e($name),
        'value' => e($value),
        'autocomplete' => e((string) ($opts['autocomplete'] ?? 'off')),
    ];
    if ($required) {
        $attrs['required'] = 'required';
    }
    if (!empty($opts['readonly'])) {
        $attrs['readonly'] = 'readonly';
    }
    foreach (['placeholder' => 'placeholder', 'min' => 'min', 'max' => 'max', 'pattern' => 'pattern',
                 'inputmode' => 'inputmode', 'maxlength' => 'maxlength', 'minlength' => 'minlength'] as $key => $attr) {
        if (isset($opts[$key]) && $opts[$key] !== '') {
            $attrs[$attr] = e((string) $opts[$key]);
        }
    }
    foreach (($opts['data'] ?? []) as $dataKey => $dataValue) {
        $attrs['data-' . $dataKey] = e((string) $dataValue);
    }
    if (isset($opts['class'])) {
        $attrs['class'] = e((string) $opts['class']);
    }
    if (isset($opts['attrs'])) {
        $attrs['data-extra'] = '';
    }
    $err = nb_error_for($errors, $name);
    if ($err !== '') {
        $attrs['aria-invalid'] = 'true';
        $attrs['aria-describedby'] = 'err-' . $name;
    }
    $html = '<div class="' . nb_field_class($errors, $name) . '">';
    $html .= nb_label_html($id, $label, $required, !empty($opts['optional']));
    $html .= '<input';
    foreach ($attrs as $attr => $attrValue) {
        if ($attr === 'data-extra') {
            $html .= ' ' . (string) $opts['attrs'];
            continue;
        }
        $html .= ' ' . $attr . '="' . $attrValue . '"';
    }
    $html .= '>';
    $html .= nb_error_html($errors, $name);
    $html .= nb_help_html($opts);
    $html .= '</div>';
    return $html;
}

function nb_select(array $errors, string $name, string $label, string $value, array $choices, array $opts = []): string
{
    $id = 'field-' . $name;
    $required = !empty($opts['required']);
    $err = nb_error_for($errors, $name);
    $html = '<div class="' . nb_field_class($errors, $name) . '">';
    $html .= nb_label_html($id, $label, $required, !empty($opts['optional']));
    $html .= '<select id="' . e($id) . '" name="' . e($name) . '"'
        . ($required ? ' required' : '')
        . ($err !== '' ? ' aria-invalid="true" aria-describedby="err-' . e($name) . '"' : '')
        . '>';
    if (!empty($opts['placeholder'])) {
        $html .= '<option value="">' . e((string) $opts['placeholder']) . '</option>';
    }
    foreach ($choices as $choiceValue => $choiceLabel) {
        $selected = ((string) $choiceValue === $value) ? ' selected' : '';
        $html .= '<option value="' . e((string) $choiceValue) . '"' . $selected . '>' . e((string) $choiceLabel) . '</option>';
    }
    $html .= '</select>';
    $html .= nb_error_html($errors, $name);
    $html .= nb_help_html($opts);
    $html .= '</div>';
    return $html;
}

function nb_textarea(array $errors, string $name, string $label, string $value, array $opts = []): string
{
    $id = 'field-' . $name;
    $required = !empty($opts['required']);
    $err = nb_error_for($errors, $name);
    $html = '<div class="' . nb_field_class($errors, $name) . '">';
    $html .= nb_label_html($id, $label, $required, !empty($opts['optional']));
    $html .= '<textarea id="' . e($id) . '" name="' . e($name) . '" rows="' . (int) ($opts['rows'] ?? 4) . '"'
        . ($required ? ' required' : '')
        . ($err !== '' ? ' aria-invalid="true" aria-describedby="err-' . e($name) . '"' : '')
        . '>' . e($value) . '</textarea>';
    $html .= nb_error_html($errors, $name);
    $html .= nb_help_html($opts);
    $html .= '</div>';
    return $html;
}

function nb_checkbox(array $errors, string $name, string $label, bool $checked, array $opts = []): string
{
    $id = 'field-' . $name;
    $html = '<div class="' . nb_field_class($errors, $name) . ' checkbox-field">';
    $html .= '<label class="checkbox-line" for="' . e($id) . '">';
    $html .= '<input type="checkbox" id="' . e($id) . '" name="' . e($name) . '" value="1"'
        . ($checked ? ' checked' : '') . '>';
    $html .= '<span>' . $label . '</span>';
    $html .= '</label>';
    $html .= nb_error_html($errors, $name);
    $html .= '</div>';
    return $html;
}

/**
 * A password field with the Show Password toggle and (optionally) a strength
 * meter. The meter starts in the Weak state server-side and is updated by
 * js/main.js only after the user types.
 */
function nb_password_input(array $errors, string $name, string $label, array $opts = []): string
{
    $id = 'field-' . $name;
    $required = !empty($opts['required']);
    $err = nb_error_for($errors, $name);
    $maxlength = isset($opts['maxlength']) ? ' maxlength="' . e((string) $opts['maxlength']) . '"' : '';
    $extra = !empty($opts['attrs']) ? ' ' . (string) $opts['attrs'] : '';
    $data = '';
    foreach (($opts['data'] ?? []) as $dataKey => $dataValue) {
        $data .= ' data-' . e((string) $dataKey) . '="' . e((string) $dataValue) . '"';
    }
    $html = '<div class="' . nb_field_class($errors, $name) . '">';
    $html .= nb_label_html($id, $label, $required, !empty($opts['optional']));
    $html .= '<div class="password-wrap">';
    $html .= '<input type="password" id="' . e($id) . '" name="' . e($name) . '" value="" autocomplete="new-password"'
        . ($required ? ' required' : '') . $maxlength . $extra . $data
        . ($err !== '' ? ' aria-invalid="true" aria-describedby="err-' . e($name) . '"' : '')
        . '>';
    $html .= '<button type="button" class="link-button show-password" data-toggle-password="' . e($id) . '" aria-pressed="false">Show Password</button>';
    $html .= '</div>';
    if (!empty($opts['strength'])) {
        $html .= '<div class="strength-meter" data-strength-for="' . e($id) . '" data-strength="Weak" aria-live="polite">';
        $html .= '<div class="strength-bars" aria-hidden="true"><span></span><span></span><span></span></div>';
        $html .= '<p class="strength-label">Strength: <strong>Weak</strong></p>';
        $html .= '</div>';
    }
    $html .= nb_error_html($errors, $name);
    $html .= nb_help_html($opts);
    $html .= '</div>';
    return $html;
}

/** The image CAPTCHA widget. */
function nb_captcha_field(array $errors, array $opts = []): string
{
    $disabled = !empty($opts['disabled']) ? ' disabled' : '';
    $html = '<div class="' . nb_field_class($errors, 'captcha') . ' captcha-field">';
    $html .= nb_label_html('field-captcha', 'CAPTCHA', true);
    $html .= '<div class="captcha-row">';
    $html .= '<img id="captcha-image" class="captcha-image" src="' . e(nb_url('captcha_image.php?t=' . time())) . '" alt="CAPTCHA image" width="190" height="62">';
    $html .= '<button type="button" class="btn btn-quiet captcha-refresh" data-captcha-target="captcha-image">Refresh code</button>';
    $html .= '</div>';
    $html .= '<input type="text" id="field-captcha" name="captcha" value="" autocomplete="off" maxlength="6" required' . $disabled
        . (nb_error_for($errors, 'captcha') !== '' ? ' aria-invalid="true" aria-describedby="err-captcha"' : '')
        . '>';
    $html .= nb_error_html($errors, 'captcha');
    $html .= '<p class="field-help">Type the characters in the image. Letters are not case-sensitive.</p>';
    $html .= '</div>';
    return $html;
}

/** Honeypot: hidden from people, irresistible to naive bots. */
function nb_honeypot(): string
{
    return '<div class="hp-field" aria-hidden="true">'
        . '<label for="website">Website</label>'
        . '<input type="text" id="website" name="website" value="" tabindex="-1" autocomplete="off">'
        . '</div>';
}