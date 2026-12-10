<?php

// A function based Joomla 3 router: ComponentRouterNamespaceRector leaves it alone and Joomla
// keeps using it through its legacy router, so no RouterFactory may be registered.
defined('_JEXEC') or die;

function FuncrouterBuildRoute(&$query)
{
    return [];
}

function FuncrouterParseRoute($segments)
{
    return [];
}
