<?php

use PHPUnit\Framework\TestCase;

// hasher.php includes base/payubase.php relative to the working directory, so
// the test runs from the directory that holds both.
chdir(__DIR__ . '/..');
require_once __DIR__ . '/../resources/hasher.php';

class HasherValidateHashTest extends TestCase
{
    private function hasher()
    {
        // Hasher::__construct() reaches the credentials through
        // base::getInstance(), a static call to a non-static method, which is a
        // separate defect. This test only needs validate_hash(), so it builds
        // the object without running the constructor.
        $reflection = new ReflectionClass('Hasher');

        return $reflection->newInstanceWithoutConstructor();
    }

    private function params($udf1)
    {
        return array(
            'txnid' => '20200429103010',
            'amount' => '10',
            'productinfo' => 'iPhone',
            'firstname' => 'Ashish',
            'email' => 'test@gmail.com',
            'status' => 'success',
            'udf1' => $udf1,
            'udf2' => '',
            'udf3' => '',
            'udf4' => '',
            'udf5' => '',
            'additional_charge' => '',
        );
    }

    public function testReverseHashCarriesTheUserDefinedFields()
    {
        $GLOBALS['key'] = 'gtKFFx';
        $GLOBALS['salt'] = 'eCwWELxi';

        // sha512(SALT|status||||||udf5|udf4|udf3|udf2|udf1|email|firstname|productinfo|amount|txnid|key)
        $expected = hash(
            'sha512',
            'eCwWELxi|success||||||'
            . '||||order-42'
            . '|test@gmail.com|Ashish|iPhone|10|20200429103010|gtKFFx'
        );

        $this->assertSame($expected, $this->hasher()->validate_hash($this->params('order-42')));
    }

    public function testReverseHashWithEveryUdfEmptyKeepsTheHistoricalSequence()
    {
        $GLOBALS['key'] = 'gtKFFx';
        $GLOBALS['salt'] = 'eCwWELxi';

        // The literal pipe run this replaced produced exactly this sequence, so
        // a merchant who sets no udf sees no change.
        $expected = hash(
            'sha512',
            'eCwWELxi|success||||||'
            . '||||'
            . '|test@gmail.com|Ashish|iPhone|10|20200429103010|gtKFFx'
        );

        $this->assertSame($expected, $this->hasher()->validate_hash($this->params('')));
    }
}
