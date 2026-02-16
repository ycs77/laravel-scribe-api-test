<?php

namespace App\Support\Scribe;

use Knuckles\Camel\Output\OutputEndpointData;
use Knuckles\Scribe\Tools\Utils;
use Knuckles\Scribe\Writing\OpenApiSpecGenerators\Base31Generator;

class FixedBase31Generator extends Base31Generator
{
    public function generateSchemaForResponseValue(
        mixed $value,
        OutputEndpointData $endpoint,
        string $path
    ): array {
        $schema = parent::generateSchemaForResponseValue($value, $endpoint, $path);

        $field = $endpoint->responseFields[$path] ?? null;
        if ($field === null) {
            return $schema;
        }

        // 處理 example 覆蓋
        // Base31Generator 會將 example 轉成 examples 陣列
        if ($field->example !== null) {
            $schema['examples'] = [$field->example];
        }

        // 如果 ResponseField 有顯式宣告 type，用它覆蓋推斷出來的錯誤型別
        if (! empty($field->type)) {
            if (Utils::isArrayType($field->type)) {
                // 陣列型別如 'integer[]'：確保 items.type 被正確設定
                // 優先順序：type 宣告的 base type → example → response value
                // 注意：'array' 經 normalizeTypeName 會變成 'string[]'（base type 為 string 是推斷的假值）
                if (! isset($schema['items'])) {
                    $baseType = Utils::getBaseTypeFromArrayType($field->type);
                    $itemType = $this->convertScribeOrPHPTypeToOpenAPIType($baseType);

                    // 若 base type 是 string（可能是 normalizeTypeName 的 fallback），
                    // 嘗試從 example 或 response value 取得更準確的型別
                    if ($baseType === 'string') {
                        $example = $field->example;
                        if (is_array($example) && ! empty($example)) {
                            $itemType = $this->convertScribeOrPHPTypeToOpenAPIType(gettype($example[0]));
                        } elseif (is_array($value) && ! empty($value)) {
                            $itemType = $this->convertScribeOrPHPTypeToOpenAPIType(gettype($value[0]));
                        }
                    }

                    $schema['items']['type'] = $itemType;
                }
            } else {
                // 非陣列型別：用顯式宣告覆蓋推斷的型別
                $explicitType = $this->convertScribeOrPHPTypeToOpenAPIType($field->type);

                if (isset($schema['type'])) {
                    if (is_array($schema['type'])) {
                        // nullable 情況: ['string', 'null'] → ['integer', 'null']
                        $schema['type'] = array_map(
                            fn ($t) => $t === 'null' ? 'null' : $explicitType,
                            $schema['type']
                        );
                    } else {
                        $schema['type'] = $explicitType;
                    }
                }
            }
        }

        return $schema;
    }
}
