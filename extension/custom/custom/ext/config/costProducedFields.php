<?php
/**
 * Register costProducedFields to custom module's whitelist.
 * This ensures the whitelist check passes in custom/ajaxSaveCustomFields,
 * because only the custom module's config is loaded at that point,
 * not the pivot module's extension config.
 */
$config->custom->customFields['pivot']['preview'][] = 'costProducedFields';
