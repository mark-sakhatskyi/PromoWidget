<?php
declare(strict_types=1);

namespace MarkSakhatskyi\PromoWidget\Model\Config\Backend;

use Magento\Framework\App\Config\Value;
use Magento\Framework\Exception\LocalizedException;

class ButtonColor extends Value
{
    public const PATTERN = '/^#[0-9a-fA-F]{6}$/D';

    public function beforeSave()
    {
        $value = trim((string) $this->getValue());

        if ($value !== '' && !preg_match(self::PATTERN, $value)) {
            throw new LocalizedException(__('Enter a button color in #RRGGBB format.'));
        }

        $this->setValue($value);

        return parent::beforeSave();
    }
}
