<?php

declare(strict_types=1);

namespace Joomla\CMS\Plugin;

/**
 * Minimal stand-in for Joomla's base plugin class so the content plugin can be
 * exercised outside the CMS.
 */
class CMSPlugin
{
    public object $params;
}
