<?php

namespace Acme\Component\Example\Site\Model;

// Without an import, CMSObject resolves to Acme\Component\Example\Site\Model\CMSObject.
class ExampleModel
{
    /**
     * @return CMSObject
     */
    public function getItem(): CMSObject
    {
        return new CMSObject();
    }
}
