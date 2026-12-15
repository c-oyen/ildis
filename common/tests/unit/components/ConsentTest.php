<?php

namespace common\tests\unit\components;

use Codeception\Test\Unit;
use common\components\Consent;

class ConsentTest extends Unit
{
    protected function _after()
    {
        unset($_COOKIE[Consent::COOKIE], $_SERVER['HTTP_SEC_GPC']);
    }

    public function testAnalyticsNeedsAnExplicitYes()
    {
        $this->assertFalse(Consent::allowsAnalytics());
        foreach (['', 'x', '1', '[]', '{"analytics":false}', '{"analytics":"false"}'] as $value) {
            $_COOKIE[Consent::COOKIE] = $value;
            $this->assertFalse(Consent::allowsAnalytics(), $value);
        }
        $_COOKIE[Consent::COOKIE] = ['analytics' => true];
        $this->assertFalse(Consent::allowsAnalytics());

        // The unsigned value exactly as site.js writes it
        $_COOKIE[Consent::COOKIE] = '{"v":1,"analytics":true}';
        $this->assertTrue(Consent::allowsAnalytics());

        $_SERVER['HTTP_SEC_GPC'] = '1';
        $this->assertFalse(Consent::allowsAnalytics());
    }
}
