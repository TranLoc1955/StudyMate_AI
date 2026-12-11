<?php
namespace App\Core;

abstract class Controller
{
    protected function user(Request $request): ?array
    {
        return $request->getUser();
    }

    protected function validate(array $data, array $rules): array
    {
        $errors = [];

        foreach ($rules as $field => $fieldRules) {
            $ruleList = is_array($fieldRules) ? $fieldRules : explode('|', $fieldRules);
            $value = $data[$field] ?? null;

            foreach ($ruleList as $rule) {
                $params = [];
                if (str_contains($rule, ':')) {
                    [$rule, $paramStr] = explode(':', $rule, 2);
                    $params = explode(',', $paramStr);
                }

                switch ($rule) {
                    case 'required':
                        if ($value === null || $value === '' || (is_array($value) && empty($value))) {
                            $errors[$field][] = "Trường {$field} là bắt buộc.";
                        }
                        break;

                    case 'email':
                        if (!empty($value) && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                            $errors[$field][] = "Trường {$field} phải là địa chỉ email hợp lệ.";
                        }
                        break;

                    case 'min':
                        $min = (int)($params[0] ?? 0);
                        if (!empty($value) && mb_strlen((string)$value) < $min) {
                            $errors[$field][] = "Trường {$field} phải có ít nhất {$min} ký tự.";
                        }
                        break;

                    case 'max':
                        $max = (int)($params[0] ?? 0);
                        if (!empty($value) && mb_strlen((string)$value) > $max) {
                            $errors[$field][] = "Trường {$field} không được vượt quá {$max} ký tự.";
                        }
                        break;

                    case 'numeric':
                        if (!empty($value) && !is_numeric($value)) {
                            $errors[$field][] = "Trường {$field} phải là chữ số.";
                        }
                        break;

                    case 'integer':
                        if (!empty($value) && !filter_var($value, FILTER_VALIDATE_INT)) {
                            $errors[$field][] = "Trường {$field} phải là số nguyên.";
                        }
                        break;

                    case 'in':
                        if (!empty($value) && !in_array((string)$value, $params, true)) {
                            $errors[$field][] = "Trường {$field} phải là một trong các giá trị: " . implode(', ', $params);
                        }
                        break;
                }
            }
        }

        if (!empty($errors)) {
            // Flatten first error per field for concise client notification
            $formatted = [];
            foreach ($errors as $field => $fieldErrors) {
                $formatted[$field] = $fieldErrors[0];
            }
            Response::unprocessable($formatted, "Dữ liệu gửi lên không hợp lệ.");
        }

        return $data;
    }
}
