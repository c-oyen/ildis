<?php

namespace backend\assets_b;

use kartik\editors\assets\CodemirrorAsset;

/**
 * Keeps the HTML source view of the rich text editor, but as a plain text box:
 * the original bundle loads CodeMirror from a third-party CDN.
 */
class PlainCodeViewAsset extends CodemirrorAsset
{
    public $sourcePath = null;
    public $js = [];
    public $css = [];

    public function includeLibraries($files = [])
    {
        return $this;
    }
}
