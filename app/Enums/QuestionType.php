<?php

namespace App\Enums;

enum QuestionType: string
{
    case Buttons = 'buttons';
    case Scale = 'scale';
    case Combination = 'combination';

    public function label(): string
    {
        return match ($this) {
            self::Buttons => 'ボタン選択',
            self::Scale => '10段階評価',
            self::Combination => '年代 × 性別',
        };
    }
}
