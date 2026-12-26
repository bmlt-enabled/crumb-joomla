<?php

/**
 * @package         Crumb
 * @copyright   (C) 2026 bmlt-enabled. All rights reserved.
 * @license         GNU General Public License version 2 or later
 */

namespace BmltEnabled\Module\Crumb\Site\Dispatcher;

\defined('_JEXEC') or die;

use BmltEnabled\Module\Crumb\Site\Helper\CrumbHelper;
use Joomla\CMS\Dispatcher\AbstractModuleDispatcher;

/**
 * Renders tmpl/default.php. Without this class Joomla falls back to a legacy
 * mod_crumb.php entry file, which this module doesn't have, and outputs nothing.
 */
class Dispatcher extends AbstractModuleDispatcher
{
    /**
     * @return array<string,mixed>
     */
    protected function getLayoutData(): array
    {
        return parent::getLayoutData() + ['helper' => new CrumbHelper()];
    }
}
