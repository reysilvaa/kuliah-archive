<?php

namespace App\Helpers\Koperasi\View;

use App\Helpers\Koperasi\Constants\EnumValues;

class FormOptionsHelper
{
    /**
     * Get tenor options for select dropdown
     */
    public static function getTenorOptions(): array
    {
        $options = EnumValues::get('tenor_options');
        $result = [];
        
        foreach ($options as $option) {
            $result[] = [
                'value' => $option->name,
                'label' => $option->value,
                'text' => $option->value
            ];
        }
        
        return $result;
    }

    /**
     * Get paket options for select dropdown
     */
    public static function getPaketOptions(): array
    {
        $options = EnumValues::get('paket_options');
        $result = [];
        
        foreach ($options as $option) {
            $result[] = [
                'value' => $option->name,
                'label' => $option->value,
                'text' => $option->value
            ];
        }
        
        return $result;
    }

    /**
     * Get jenis pengajuan options for select dropdown
     */
    public static function getJenisPengajuanOptions(): array
    {
        $options = EnumValues::get('jenis_pengajuan_options');
        $result = [];
        
        foreach ($options as $option) {
            $result[] = [
                'value' => $option->name,
                'label' => $option->value,
                'text' => $option->value
            ];
        }
        
        return $result;
    }

    /**
     * Get all form options in one call
     */
    public static function getAllFormOptions(): array
    {
        return [
            'tenor_options' => self::getTenorOptions(),
            'paket_options' => self::getPaketOptions(),
            'jenis_pengajuan_options' => self::getJenisPengajuanOptions(),
        ];
    }

    /**
     * Generate select options HTML
     */
    public static function generateSelectOptions(array $options, $selectedValue = null, $placeholder = null): string
    {
        $html = '';
        
        if ($placeholder) {
            $html .= '<option value="">' . htmlspecialchars($placeholder) . '</option>';
        }
        
        foreach ($options as $option) {
            $selected = ($option['value'] == $selectedValue) ? ' selected' : '';
            $html .= '<option value="' . htmlspecialchars($option['value']) . '"' . $selected . '>';
            $html .= htmlspecialchars($option['text']);
            $html .= '</option>';
        }
        
        return $html;
    }
}