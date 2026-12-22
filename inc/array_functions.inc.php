<?php
// Purpose        compatibility facade delegating array helpers to FirebirdWebAdmin\Core\PanelState

function array_moveto_top($arr, $pos)
{
    return \FirebirdWebAdmin\Core\PanelState::moveToTop(is_array($arr) ? $arr : array(), (int) $pos);
}

function get_max_key($arr)
{
    return \FirebirdWebAdmin\Core\PanelState::maxKey(is_array($arr) ? $arr : array());
}
