<?php
/**
 * Class library Form: membuat form HTML secara dinamis.
 * Tipe field: text, textarea, select, radio, checkbox, password, date, email, hidden.
 */
class Form
{
    private $fields = [];
    private $action;
    private $submit;
    private $values = [];
    private $errors = [];

    private static $allowed = [
        "text", "textarea", "select", "radio", "checkbox",
        "password", "date", "email", "hidden"
    ];

    public function __construct($action = "", $submit = "Submit Form")
    {
        $this->action = $action;
        $this->submit = $submit;
    }

    /**
     * @param array $attrs opsi: required (bool), default (nilai awal), placeholder (string)
     */
    public function addField($name, $label, $type = "text", $options = [], $attrs = [])
    {
        if (!in_array($type, self::$allowed, true)) $type = "text";
        $this->fields[] = [
            "name" => $name, "label" => $label, "type" => $type,
            "options" => $options, "attrs" => $attrs
        ];
    }

    /** Mengisi nilai field (mis. dari $_POST atau data database). */
    public function setValues(array $values)
    {
        $this->values = $values;
    }

    /** Mengisi pesan kesalahan per field: ["nama_field" => "pesan"]. */
    public function setErrors(array $errors)
    {
        $this->errors = $errors;
    }

    /** Validasi sisi server berdasarkan atribut required dan tipe email. */
    public function validate(array $data)
    {
        $errors = [];
        foreach ($this->fields as $f) {
            $n = $f["name"];
            $v = $data[$n] ?? "";
            $kosong = is_array($v) ? count($v) === 0 : trim((string)$v) === "";
            if (!empty($f["attrs"]["required"]) && $kosong) {
                $errors[$n] = $f["label"] . " wajib diisi.";
            } elseif ($f["type"] === "email" && !$kosong
                && !filter_var($v, FILTER_VALIDATE_EMAIL)) {
                $errors[$n] = "Format " . $f["label"] . " tidak valid.";
            }
        }
        return $errors;
    }

    private function e($value)
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
    }

    private function nilai($field)
    {
        if (array_key_exists($field["name"], $this->values)) {
            return $this->values[$field["name"]];
        }
        return $field["attrs"]["default"] ?? "";
    }

    public function displayForm()
    {
        echo '<form action="' . $this->e($this->action) . '" method="POST">';
        foreach ($this->fields as $field) {
            if ($field["type"] === "hidden") {
                echo '<input type="hidden" name="' . $this->e($field["name"])
                    . '" value="' . $this->e($this->nilai($field)) . '">';
            }
        }
        echo '<table class="form-table">';
        foreach ($this->fields as $field) {
            $name = $this->e($field["name"]);
            $type = $field["type"];
            $cur  = $this->nilai($field);
            $req  = !empty($field["attrs"]["required"]) ? " required" : "";
            $ph   = isset($field["attrs"]["placeholder"])
                ? ' placeholder="' . $this->e($field["attrs"]["placeholder"]) . '"' : "";

            if ($type === "hidden") continue; // sudah dicetak di atas tabel

            echo '<tr><td><label>' . $this->e($field["label"]) . '</label></td><td>';

            switch ($type) {
                case "textarea":
                    echo '<textarea name="' . $name . '" rows="5"' . $req . $ph . '>'
                        . $this->e($cur) . '</textarea>';
                    break;

                case "select":
                    echo '<select name="' . $name . '"' . $req . '>';
                    foreach ($field["options"] as $v => $label) {
                        $sel = ((string)$v === (string)$cur) ? " selected" : "";
                        echo '<option value="' . $this->e($v) . '"' . $sel . '>'
                            . $this->e($label) . '</option>';
                    }
                    echo '</select>';
                    break;

                case "radio":
                    foreach ($field["options"] as $v => $label) {
                        $chk = ((string)$v === (string)$cur) ? " checked" : "";
                        echo '<label class="opt"><input type="radio" name="' . $name
                            . '" value="' . $this->e($v) . '"' . $chk . $req . '> '
                            . $this->e($label) . '</label> ';
                    }
                    break;

                case "checkbox":
                    $dipilih = array_map('strval', (array)$cur);
                    foreach ($field["options"] as $v => $label) {
                        $chk = in_array((string)$v, $dipilih, true) ? " checked" : "";
                        echo '<label class="opt"><input type="checkbox" name="' . $name
                            . '[]" value="' . $this->e($v) . '"' . $chk . '> '
                            . $this->e($label) . '</label> ';
                    }
                    break;

                case "password":
                    // Password tidak pernah diisi ulang demi keamanan.
                    echo '<input type="password" name="' . $name . '"' . $req . $ph . '>';
                    break;

                default: // text, date, email
                    echo '<input type="' . $this->e($type) . '" name="' . $name
                        . '" value="' . $this->e($cur) . '"' . $req . $ph . '>';
            }

            if (isset($this->errors[$field["name"]])) {
                echo '<div class="error">' . $this->e($this->errors[$field["name"]]) . '</div>';
            }
            echo '</td></tr>';
        }
        echo '<tr><td colspan="2"><button type="submit">'
            . $this->e($this->submit) . '</button></td></tr>';
        echo '</table></form>';
    }
}
