<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\FreeGiftHyva\Plugin\Block\Widget;

use BlueFairy\FreeGift\Block\Widget\Countdown;
use Hyva\Theme\Service\CurrentTheme;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Module\Dir;

/**
 * In a Hyvä theme the countdown block has this module's template in the place of its own default.
 *
 * A "data" argument in di.xml cannot do this: Magento passes the parameters of a widget, and the arguments of a block in
 * layout XML, as "data" when it creates the block, and they replace the configured ones.
 */
class HyvaCountdownTemplate
{
    private const LUMA = 'BlueFairy_FreeGift::widget/countdown.phtml';
    private const HYVA = 'BlueFairy_FreeGiftHyva::widget/countdown.phtml';

    /**
     * @param CurrentTheme $currentTheme
     * @param Dir $moduleDir
     * @param DirectoryList $directoryList
     */
    public function __construct(
        private readonly CurrentTheme $currentTheme,
        private readonly Dir $moduleDir,
        private readonly DirectoryList $directoryList
    ) {
    }

    /**
     * Any other template stays, and so does a theme's own copy of the default one.
     *
     * The template is part of the block's cache key, which is built from this answer too.
     *
     * @param Countdown $subject
     * @param string|null $result
     * @return string|null
     */
    public function afterGetTemplate(Countdown $subject, ?string $result): ?string
    {
        if ($result !== self::LUMA || !$this->currentTheme->isHyva()) {
            return $result;
        }

        $file = $this->sourceOf((string) $subject->getTemplateFile(self::LUMA));

        return str_starts_with($file, $this->moduleDir->getDir('BlueFairy_FreeGift') . '/') ? self::HYVA : $result;
    }

    /**
     * The template itself, when Magento answers with the minified copy it serves with Minify Html at Yes.
     *
     * The copy has the same path as the template, below a folder of its own instead of Magento's root.
     *
     * @param string $file
     * @return string
     */
    private function sourceOf(string $file): string
    {
        $copies = $this->directoryList->getPath(DirectoryList::TMP_MATERIALIZATION_DIR) . '/';

        return str_starts_with($file, $copies)
            ? $this->directoryList->getRoot() . '/' . substr($file, strlen($copies))
            : $file;
    }
}
