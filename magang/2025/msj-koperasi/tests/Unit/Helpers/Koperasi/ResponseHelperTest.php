<?php

namespace Tests\Unit\Helpers\Koperasi;

use App\Helpers\Koperasi\ResponseHelper;
use Tests\TestCase;

class ResponseHelperTest extends TestCase
{
    /**
     * Test response method with success
     */
    public function test_response_with_success(): void
    {
        $result = ResponseHelper::response(true, 'Success message', ['key' => 'value']);

        $this->assertTrue($result['success']);
        $this->assertEquals('Success message', $result['message']);
        $this->assertEquals(['key' => 'value'], $result['data']);
    }

    /**
     * Test response method with failure
     */
    public function test_response_with_failure(): void
    {
        $result = ResponseHelper::response(false, 'Error message');

        $this->assertFalse($result['success']);
        $this->assertEquals('Error message', $result['message']);
        $this->assertArrayNotHasKey('data', $result);
    }

    /**
     * Test response method without data
     */
    public function test_response_without_data(): void
    {
        $result = ResponseHelper::response(true, 'Success');

        $this->assertTrue($result['success']);
        $this->assertEquals('Success', $result['message']);
        $this->assertArrayNotHasKey('data', $result);
    }

    /**
     * Test json method returns JSON response
     */
    public function test_json_returns_json_response(): void
    {
        $result = ResponseHelper::json(true, 'Success', ['test' => 'data']);

        $this->assertInstanceOf(\Illuminate\Http\JsonResponse::class, $result);

        $data = $result->getData(true);
        $this->assertTrue($data['success']);
        $this->assertEquals('Success', $data['message']);
        $this->assertEquals(['test' => 'data'], $data['data']);
    }

    /**
     * Test json method with error
     */
    public function test_json_with_error(): void
    {
        $result = ResponseHelper::json(false, 'Error occurred');

        $this->assertInstanceOf(\Illuminate\Http\JsonResponse::class, $result);

        $data = $result->getData(true);
        $this->assertFalse($data['success']);
        $this->assertEquals('Error occurred', $data['message']);
    }

    /**
     * Test json method with array data
     */
    public function test_json_with_array_data(): void
    {
        $testData = [
            'name' => 'Test',
            'value' => 123,
            'items' => ['a', 'b', 'c'],
        ];

        $result = ResponseHelper::json(true, 'Success', $testData);

        $data = $result->getData(true);
        $this->assertEquals($testData, $data['data']);
    }

    /**
     * Test json method with object data
     */
    public function test_json_with_object_data(): void
    {
        $object = (object) ['id' => 1, 'name' => 'Test'];

        $result = ResponseHelper::json(true, 'Success', $object);

        $data = $result->getData(true);
        $this->assertEquals(['id' => 1, 'name' => 'Test'], (array) $data['data']);
    }
}
