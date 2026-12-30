<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\FreeGiftHyva\Plugin\CustomerData;

use Hyva\Theme\Service\CurrentTheme;
use Magento\Checkout\CustomerData\ItemPoolInterface;

/**
 * In a Hyvä theme the minicart says that a gift is free among the details of the line.
 *
 * The core module puts the text in the line's message, which Luma shows as a notice. Hyvä's minicart shows a message as
 * an error, in red. Its details are always in view, so the text is a label without a value there.
 */
class GiftLabelInMinicart
{
    /**
     * Where the core module (1.2.6 and later) puts the text on its own.
     */
    private const LABEL = 'bluefairy_freegift_label';

    /**
     * @param CurrentTheme $currentTheme
     */
    public function __construct(private readonly CurrentTheme $currentTheme)
    {
    }

    /**
     * Another extension's plugin may return nothing; that is handed on as it came.
     *
     * @param ItemPoolInterface $subject
     * @param mixed $result
     * @return mixed
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     */
    public function afterGetItemData(ItemPoolInterface $subject, mixed $result): mixed
    {
        $label = is_array($result) ? ($result[self::LABEL] ?? '') : '';
        if (!is_array($result) || !is_string($label) || $label === '' || !$this->currentTheme->isHyva()) {
            return $result;
        }

        $message = $result['message'] ?? '';
        $options = $result['options'] ?? [];
        $result['message'] = is_string($message) ? trim(str_replace($label, '', $message)) : $message;
        $result['options'] = [...(is_array($options) ? $options : []), ['label' => $label, 'value' => '']];

        return $result;
    }
}
