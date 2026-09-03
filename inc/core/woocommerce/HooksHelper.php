<?php

namespace Waboot\inc\core\woocommerce;

use Waboot\inc\core\woocommerce\hooks_shortcuts\CartHooksHelperTrait;

class HooksHelper
{
    use CartHooksHelperTrait;

    public static function getInstance(): ?HooksHelper
    {
        static $instance = null;
        if (null === $instance) {
            $instance = new static();
        }

        return $instance;
    }

    protected function __construct()
    {
    }

    private function __clone()
    {
    }

    //public e non private: da PHP 8 i metodi magici hanno una visibilità imposta, e un __wakeup()
    //privato emette un warning a ogni caricamento della classe
    public function __wakeup()
    {
        throw new \RuntimeException('HooksHelper non può essere deserializzato');
    }
}