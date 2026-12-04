<?php

namespace App\Helpers\Koperasi;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ValidationHelper
{
    public static function validate(
        string $dmenu,
        ?string $excludeKey = null,
        array $customRules = [],
        array $customMessages = []
    ): array {
        $query = DB::table('sys_table')
            ->where('dmenu', $dmenu)
            ->whereNotNull('validate')
            ->where('validate', '!=', '');

        $tableData = $query->get();

        $rules = [];
        $messages = [];

        foreach ($tableData as $row) {
            if ($row->validate) {
                $fieldRules = $row->validate;

                if ($excludeKey && str_contains($fieldRules, 'unique:')) {
                    $fieldRules = preg_replace(
                        '/unique:([^,|]+),([^,|]+)/',
                        "unique:$1,$2,{$excludeKey},$2",
                        $fieldRules
                    );
                }

                $rules[$row->field] = $fieldRules;
            }
        }

        $rules = array_merge($rules, $customRules);
        $messages = array_merge($messages, $customMessages);

        $validator = Validator::make(request()->all(), $rules, $messages);

        if ($validator->fails()) {
            return [
                'success' => false,
                'errors' => $validator->errors(),
                'validator' => $validator,
            ];
        }

        $validatedData = $validator->validated();

        $additionalFields = ['create_user_access', 'password'];
        foreach ($additionalFields as $field) {
            if (request()->has($field) && ! array_key_exists($field, $validatedData)) {
                $validatedData[$field] = request()->input($field);
            }
        }

        return [
            'success' => true,
            'data' => $validatedData,
        ];
    }

    public static function validateCustom(array $rules, array $messages = [], ?array $data = null): array
    {
        $inputData = $data ?? request()->all();
        
        $validator = Validator::make($inputData, $rules, $messages);

        if ($validator->fails()) {
            return [
                'success' => false,
                'errors' => $validator->errors(),
                'validator' => $validator,
            ];
        }

        $validatedData = $validator->validated();

        if ($data === null) {
            $additionalFields = ['create_user_access', 'password'];
            foreach ($additionalFields as $field) {
                if (request()->has($field) && ! array_key_exists($field, $validatedData)) {
                    $validatedData[$field] = request()->input($field);
                }
            }
        }

        return [
            'success' => true,
            'data' => $validatedData,
        ];
    }
}
