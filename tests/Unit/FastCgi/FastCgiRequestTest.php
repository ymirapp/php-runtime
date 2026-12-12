<?php

declare(strict_types=1);

/*
 * This file is part of Ymir PHP Runtime.
 *
 * (c) Carl Alexander <support@ymirapp.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Ymir\Runtime\Tests\Unit\FastCgi;

use PHPUnit\Framework\TestCase;
use Ymir\Runtime\FastCgi\FastCgiRequest;
use Ymir\Runtime\Lambda\InvocationEvent\HttpRequestEvent;
use Ymir\Runtime\Tests\Mock\FunctionMockTrait;
use Ymir\Runtime\Tests\Mock\HttpRequestEventMockTrait;
use Ymir\Runtime\Tests\Mock\InvocationContextMockTrait;

class FastCgiRequestTest extends TestCase
{
    use FunctionMockTrait;
    use HttpRequestEventMockTrait;
    use InvocationContextMockTrait;

    public function testCreateFromInvocationEventDoesntSetHealthCheckFromRequestValues(): void
    {
        $getcwd = $this->getFunctionMock($this->getNamespace(FastCgiRequest::class), 'getcwd');
        $microtime = $this->getFunctionMock($this->getNamespace(FastCgiRequest::class), 'microtime');
        $time = $this->getFunctionMock($this->getNamespace(FastCgiRequest::class), 'time');

        $getcwd->expects($this->once())
               ->willReturn('/tmp');

        $microtime->expects($this->once())
                  ->willReturn(1617733986.080936);

        $time->expects($this->once())
             ->willReturn(1617733986);

        $event = new HttpRequestEvent($this->getInvocationContextMock(), [
            'body' => '{"ymirHealthCheck":true}',
            'headers' => ['YMIR_HEALTH_CHECK' => '1', 'ymir-health-check' => '1'],
            'rawQueryString' => 'ymirHealthCheck=1',
            'requestContext' => ['http' => ['method' => 'GET'], 'ymirHealthCheck' => true],
            'version' => '2.0',
        ]);

        $parameters = FastCgiRequest::createFromInvocationEvent($event, '/tmp/foo.php')->getParams();

        $this->assertSame('0', $parameters['YMIR_HEALTH_CHECK']);
        $this->assertSame('1', $parameters['HTTP_YMIR_HEALTH_CHECK']);
    }

    public function testCreateFromInvocationEventGivesPhpCloudFrontViewerIpForFunctionUrlEvent(): void
    {
        $event = new HttpRequestEvent($this->getInvocationContextMock(), [
            'headers' => ['cloudfront-viewer-address' => '198.51.100.10:46532', 'x-forwarded-for' => '203.0.113.9'],
            'requestContext' => ['http' => ['method' => 'GET', 'sourceIp' => '130.176.0.1']],
            'version' => '2.0',
        ]);

        $parameters = FastCgiRequest::createFromInvocationEvent($event, '/tmp/foo.php')->getParams();

        $this->assertSame('198.51.100.10', $parameters['REMOTE_ADDR']);
        $this->assertSame('198.51.100.10', $parameters['HTTP_X_FORWARDED_FOR']);
    }

    public function testCreateFromInvocationEventRemovesRejectedForwardedHostHeaders(): void
    {
        $event = $this->getHttpRequestEventMock();

        $event->method('getContext')
              ->willReturn($this->getInvocationContextMock());

        $event->method('getForwardedHost')
              ->willReturn(null);

        $event->method('getHeaders')
              ->willReturn(['host' => ['origin.example.com'], 'x-forwarded-host' => ['attacker.example'], 'x_forwarded_host' => ['attacker.example']]);

        $parameters = FastCgiRequest::createFromInvocationEvent($event, '/tmp/foo.php')->getParams();

        $this->assertSame('origin.example.com', $parameters['HTTP_HOST']);
        $this->assertSame('origin.example.com', $parameters['SERVER_NAME']);
        $this->assertArrayNotHasKey('HTTP_X_FORWARDED_HOST', $parameters);
    }

    public function testCreateFromInvocationEventSetsContentLengthWithTraceMethod(): void
    {
        $context = $this->getInvocationContextMock();
        $event = $this->getHttpRequestEventMock();
        $getcwd = $this->getFunctionMock($this->getNamespace(FastCgiRequest::class), 'getcwd');
        $microtime = $this->getFunctionMock($this->getNamespace(FastCgiRequest::class), 'microtime');
        $time = $this->getFunctionMock($this->getNamespace(FastCgiRequest::class), 'time');

        $getcwd->expects($this->once())
               ->willReturn('/tmp');

        $context->expects($this->once())
                ->method('getRequestId')
                ->willReturn('test-request-id');

        $context->expects($this->once())
                ->method('getTraceId')
                ->willReturn('test-trace-id');

        $event->expects($this->once())
              ->method('getBody')
              ->willReturn('foo');

        $event->expects($this->once())
              ->method('getContext')
              ->willReturn($context);

        $event->expects($this->once())
              ->method('getHeaders')
              ->willReturn([]);

        $event->expects($this->once())
              ->method('getMethod')
              ->willReturn('trace');

        $event->expects($this->once())
              ->method('getPath')
              ->willReturn('/');

        $event->expects($this->once())
              ->method('getProtocol')
              ->willReturn('HTTP/1.1');

        $event->expects($this->once())
              ->method('getQueryString')
              ->willReturn('');

        $event->expects($this->once())
              ->method('getSourceIp')
              ->willReturn('127.0.0.1');

        $microtime->expects($this->once())
                   ->willReturn(1617733986.080936);

        $time->expects($this->once())
             ->willReturn(1617733986);

        $request = FastCgiRequest::createFromInvocationEvent($event, '/tmp/foo.php');

        $this->assertSame('foo', $request->getContent());
        $this->assertSame([
            'AWS_REQUEST_ID' => 'test-request-id',
            'DOCUMENT_ROOT' => '/tmp',
            'GATEWAY_INTERFACE' => 'FastCGI/1.0',
            'HTTP_HOST' => 'localhost',
            'HTTP_X_AMZN_REQUEST_ID' => 'test-request-id',
            'HTTP_X_AMZN_TRACE_ID' => 'test-trace-id',
            'HTTP_X_REQUEST_ID' => 'test-request-id',
            'HTTP_X_TRACE_ID' => 'test-trace-id',
            'PATH_INFO' => '',
            'PHP_SELF' => '/foo.php',
            'QUERY_STRING' => '',
            'REMOTE_ADDR' => '127.0.0.1',
            'REMOTE_PORT' => 80,
            'REQUEST_METHOD' => 'TRACE',
            'REQUEST_TIME' => 1617733986,
            'REQUEST_TIME_FLOAT' => 1617733986.080936,
            'REQUEST_URI' => '/',
            'SCRIPT_FILENAME' => '/tmp/foo.php',
            'SCRIPT_NAME' => '/foo.php',
            'SERVER_ADDR' => '127.0.0.1',
            'SERVER_NAME' => 'localhost',
            'SERVER_PORT' => 80,
            'SERVER_PROTOCOL' => 'HTTP/1.1',
            'SERVER_SOFTWARE' => 'ymir',
            'YMIR_HEALTH_CHECK' => '0',
            '_X_AMZN_TRACE_ID' => 'test-trace-id',
        ], $request->getParams());
    }

    public function testCreateFromInvocationEventSetsContentTypeWithPostMethod(): void
    {
        $context = $this->getInvocationContextMock();
        $event = $this->getHttpRequestEventMock();
        $getcwd = $this->getFunctionMock($this->getNamespace(FastCgiRequest::class), 'getcwd');
        $microtime = $this->getFunctionMock($this->getNamespace(FastCgiRequest::class), 'microtime');
        $time = $this->getFunctionMock($this->getNamespace(FastCgiRequest::class), 'time');

        $getcwd->expects($this->once())
               ->willReturn('/tmp');

        $context->expects($this->once())
                ->method('getRequestId')
                ->willReturn('test-request-id');

        $context->expects($this->once())
                ->method('getTraceId')
                ->willReturn('test-trace-id');

        $event->expects($this->once())
              ->method('getBody')
              ->willReturn('foo');

        $event->expects($this->once())
              ->method('getContext')
              ->willReturn($context);

        $event->expects($this->once())
              ->method('getHeaders')
              ->willReturn([]);

        $event->expects($this->once())
              ->method('getMethod')
              ->willReturn('post');

        $event->expects($this->once())
              ->method('getPath')
              ->willReturn('/');

        $event->expects($this->once())
              ->method('getProtocol')
              ->willReturn('HTTP/1.1');

        $event->expects($this->once())
              ->method('getQueryString')
              ->willReturn('');

        $event->expects($this->once())
              ->method('getSourceIp')
              ->willReturn('127.0.0.1');

        $microtime->expects($this->once())
                   ->willReturn(1617733986.080936);

        $time->expects($this->once())
             ->willReturn(1617733986);

        $request = FastCgiRequest::createFromInvocationEvent($event, '/tmp/foo.php');

        $this->assertSame('foo', $request->getContent());
        $this->assertSame([
            'AWS_REQUEST_ID' => 'test-request-id',
            'CONTENT_LENGTH' => 3,
            'CONTENT_TYPE' => 'application/x-www-form-urlencoded',
            'DOCUMENT_ROOT' => '/tmp',
            'GATEWAY_INTERFACE' => 'FastCGI/1.0',
            'HTTP_HOST' => 'localhost',
            'HTTP_X_AMZN_REQUEST_ID' => 'test-request-id',
            'HTTP_X_AMZN_TRACE_ID' => 'test-trace-id',
            'HTTP_X_REQUEST_ID' => 'test-request-id',
            'HTTP_X_TRACE_ID' => 'test-trace-id',
            'PATH_INFO' => '',
            'PHP_SELF' => '/foo.php',
            'QUERY_STRING' => '',
            'REMOTE_ADDR' => '127.0.0.1',
            'REMOTE_PORT' => 80,
            'REQUEST_METHOD' => 'POST',
            'REQUEST_TIME' => 1617733986,
            'REQUEST_TIME_FLOAT' => 1617733986.080936,
            'REQUEST_URI' => '/',
            'SCRIPT_FILENAME' => '/tmp/foo.php',
            'SCRIPT_NAME' => '/foo.php',
            'SERVER_ADDR' => '127.0.0.1',
            'SERVER_NAME' => 'localhost',
            'SERVER_PORT' => 80,
            'SERVER_PROTOCOL' => 'HTTP/1.1',
            'SERVER_SOFTWARE' => 'ymir',
            'YMIR_HEALTH_CHECK' => '0',
            '_X_AMZN_TRACE_ID' => 'test-trace-id',
        ], $request->getParams());
    }

    public function testCreateFromInvocationEventWithContentLengthHeader(): void
    {
        $context = $this->getInvocationContextMock();
        $event = $this->getHttpRequestEventMock();
        $getcwd = $this->getFunctionMock($this->getNamespace(FastCgiRequest::class), 'getcwd');
        $microtime = $this->getFunctionMock($this->getNamespace(FastCgiRequest::class), 'microtime');
        $time = $this->getFunctionMock($this->getNamespace(FastCgiRequest::class), 'time');

        $getcwd->expects($this->once())
               ->willReturn('/tmp');

        $context->expects($this->once())
                ->method('getRequestId')
                ->willReturn('test-request-id');

        $context->expects($this->once())
                ->method('getTraceId')
                ->willReturn('test-trace-id');

        $event->expects($this->once())
              ->method('getBody')
              ->willReturn('foo');

        $event->expects($this->once())
              ->method('getContext')
              ->willReturn($context);

        $event->expects($this->once())
              ->method('getHeaders')
              ->willReturn(['content-length' => [42]]);

        $event->expects($this->once())
              ->method('getMethod')
              ->willReturn('get');

        $event->expects($this->once())
              ->method('getPath')
              ->willReturn('/');

        $event->expects($this->once())
              ->method('getProtocol')
              ->willReturn('HTTP/1.1');

        $event->expects($this->once())
              ->method('getQueryString')
              ->willReturn('');

        $event->expects($this->once())
              ->method('getSourceIp')
              ->willReturn('127.0.0.1');

        $microtime->expects($this->once())
            ->willReturn(1617733986.080936);

        $time->expects($this->once())
            ->willReturn(1617733986);

        $request = FastCgiRequest::createFromInvocationEvent($event, '/tmp/foo.php');

        $this->assertSame('foo', $request->getContent());
        $this->assertSame([
            'AWS_REQUEST_ID' => 'test-request-id',
            'CONTENT_LENGTH' => 42,
            'DOCUMENT_ROOT' => '/tmp',
            'GATEWAY_INTERFACE' => 'FastCGI/1.0',
            'HTTP_CONTENT_LENGTH' => 42,
            'HTTP_HOST' => 'localhost',
            'HTTP_X_AMZN_REQUEST_ID' => 'test-request-id',
            'HTTP_X_AMZN_TRACE_ID' => 'test-trace-id',
            'HTTP_X_REQUEST_ID' => 'test-request-id',
            'HTTP_X_TRACE_ID' => 'test-trace-id',
            'PATH_INFO' => '',
            'PHP_SELF' => '/foo.php',
            'QUERY_STRING' => '',
            'REMOTE_ADDR' => '127.0.0.1',
            'REMOTE_PORT' => 80,
            'REQUEST_METHOD' => 'GET',
            'REQUEST_TIME' => 1617733986,
            'REQUEST_TIME_FLOAT' => 1617733986.080936,
            'REQUEST_URI' => '/',
            'SCRIPT_FILENAME' => '/tmp/foo.php',
            'SCRIPT_NAME' => '/foo.php',
            'SERVER_ADDR' => '127.0.0.1',
            'SERVER_NAME' => 'localhost',
            'SERVER_PORT' => 80,
            'SERVER_PROTOCOL' => 'HTTP/1.1',
            'SERVER_SOFTWARE' => 'ymir',
            'YMIR_HEALTH_CHECK' => '0',
            '_X_AMZN_TRACE_ID' => 'test-trace-id',
        ], $request->getParams());
    }

    public function testCreateFromInvocationEventWithContentTypeHeader(): void
    {
        $context = $this->getInvocationContextMock();
        $event = $this->getHttpRequestEventMock();
        $getcwd = $this->getFunctionMock($this->getNamespace(FastCgiRequest::class), 'getcwd');
        $microtime = $this->getFunctionMock($this->getNamespace(FastCgiRequest::class), 'microtime');
        $time = $this->getFunctionMock($this->getNamespace(FastCgiRequest::class), 'time');

        $getcwd->expects($this->once())
               ->willReturn('/tmp');

        $context->expects($this->once())
                ->method('getRequestId')
                ->willReturn('test-request-id');

        $context->expects($this->once())
                ->method('getTraceId')
                ->willReturn('test-trace-id');

        $event->expects($this->once())
              ->method('getBody')
              ->willReturn('foo');

        $event->expects($this->once())
              ->method('getContext')
              ->willReturn($context);

        $event->expects($this->once())
            ->method('getHeaders')
            ->willReturn(['content-type' => ['text/html']]);

        $event->expects($this->once())
              ->method('getMethod')
              ->willReturn('get');

        $event->expects($this->once())
              ->method('getPath')
              ->willReturn('/');

        $event->expects($this->once())
              ->method('getProtocol')
              ->willReturn('HTTP/1.1');

        $event->expects($this->once())
              ->method('getQueryString')
              ->willReturn('');

        $event->expects($this->once())
              ->method('getSourceIp')
              ->willReturn('127.0.0.1');

        $microtime->expects($this->once())
            ->willReturn(1617733986.080936);

        $time->expects($this->once())
            ->willReturn(1617733986);

        $request = FastCgiRequest::createFromInvocationEvent($event, '/tmp/foo.php');

        $this->assertSame('foo', $request->getContent());
        $this->assertSame([
            'AWS_REQUEST_ID' => 'test-request-id',
            'CONTENT_LENGTH' => 3,
            'CONTENT_TYPE' => 'text/html',
            'DOCUMENT_ROOT' => '/tmp',
            'GATEWAY_INTERFACE' => 'FastCGI/1.0',
            'HTTP_CONTENT_TYPE' => 'text/html',
            'HTTP_HOST' => 'localhost',
            'HTTP_X_AMZN_REQUEST_ID' => 'test-request-id',
            'HTTP_X_AMZN_TRACE_ID' => 'test-trace-id',
            'HTTP_X_REQUEST_ID' => 'test-request-id',
            'HTTP_X_TRACE_ID' => 'test-trace-id',
            'PATH_INFO' => '',
            'PHP_SELF' => '/foo.php',
            'QUERY_STRING' => '',
            'REMOTE_ADDR' => '127.0.0.1',
            'REMOTE_PORT' => 80,
            'REQUEST_METHOD' => 'GET',
            'REQUEST_TIME' => 1617733986,
            'REQUEST_TIME_FLOAT' => 1617733986.080936,
            'REQUEST_URI' => '/',
            'SCRIPT_FILENAME' => '/tmp/foo.php',
            'SCRIPT_NAME' => '/foo.php',
            'SERVER_ADDR' => '127.0.0.1',
            'SERVER_NAME' => 'localhost',
            'SERVER_PORT' => 80,
            'SERVER_PROTOCOL' => 'HTTP/1.1',
            'SERVER_SOFTWARE' => 'ymir',
            'YMIR_HEALTH_CHECK' => '0',
            '_X_AMZN_TRACE_ID' => 'test-trace-id',
        ], $request->getParams());
    }

    public function testCreateFromInvocationEventWithDefaults(): void
    {
        $context = $this->getInvocationContextMock();
        $event = $this->getHttpRequestEventMock();
        $getcwd = $this->getFunctionMock($this->getNamespace(FastCgiRequest::class), 'getcwd');
        $microtime = $this->getFunctionMock($this->getNamespace(FastCgiRequest::class), 'microtime');
        $time = $this->getFunctionMock($this->getNamespace(FastCgiRequest::class), 'time');

        $getcwd->expects($this->once())
               ->willReturn('/tmp');

        $context->expects($this->once())
                ->method('getRequestId')
                ->willReturn('test-request-id');

        $context->expects($this->once())
                ->method('getTraceId')
                ->willReturn('test-trace-id');

        $event->expects($this->once())
              ->method('getBody')
              ->willReturn('foo');

        $event->expects($this->once())
              ->method('getContext')
              ->willReturn($context);

        $event->expects($this->once())
              ->method('getHeaders')
              ->willReturn([]);

        $event->expects($this->once())
              ->method('getMethod')
              ->willReturn('get');

        $event->expects($this->once())
              ->method('getPath')
              ->willReturn('/');

        $event->expects($this->once())
              ->method('getProtocol')
              ->willReturn('HTTP/1.1');

        $event->expects($this->once())
              ->method('getQueryString')
              ->willReturn('');

        $event->expects($this->once())
              ->method('getSourceIp')
              ->willReturn('127.0.0.1');

        $microtime->expects($this->once())
                  ->willReturn(1617733986.080936);

        $time->expects($this->once())
             ->willReturn(1617733986);

        $request = FastCgiRequest::createFromInvocationEvent($event, '/tmp/foo.php');

        $this->assertSame('foo', $request->getContent());
        $this->assertSame([
            'AWS_REQUEST_ID' => 'test-request-id',
            'CONTENT_LENGTH' => 3,
            'DOCUMENT_ROOT' => '/tmp',
            'GATEWAY_INTERFACE' => 'FastCGI/1.0',
            'HTTP_HOST' => 'localhost',
            'HTTP_X_AMZN_REQUEST_ID' => 'test-request-id',
            'HTTP_X_AMZN_TRACE_ID' => 'test-trace-id',
            'HTTP_X_REQUEST_ID' => 'test-request-id',
            'HTTP_X_TRACE_ID' => 'test-trace-id',
            'PATH_INFO' => '',
            'PHP_SELF' => '/foo.php',
            'QUERY_STRING' => '',
            'REMOTE_ADDR' => '127.0.0.1',
            'REMOTE_PORT' => 80,
            'REQUEST_METHOD' => 'GET',
            'REQUEST_TIME' => 1617733986,
            'REQUEST_TIME_FLOAT' => 1617733986.080936,
            'REQUEST_URI' => '/',
            'SCRIPT_FILENAME' => '/tmp/foo.php',
            'SCRIPT_NAME' => '/foo.php',
            'SERVER_ADDR' => '127.0.0.1',
            'SERVER_NAME' => 'localhost',
            'SERVER_PORT' => 80,
            'SERVER_PROTOCOL' => 'HTTP/1.1',
            'SERVER_SOFTWARE' => 'ymir',
            'YMIR_HEALTH_CHECK' => '0',
            '_X_AMZN_TRACE_ID' => 'test-trace-id',
        ], $request->getParams());
    }

    public function testCreateFromInvocationEventWithHealthCheck(): void
    {
        $context = $this->getInvocationContextMock();
        $event = $this->getHttpRequestEventMock();
        $getcwd = $this->getFunctionMock($this->getNamespace(FastCgiRequest::class), 'getcwd');
        $microtime = $this->getFunctionMock($this->getNamespace(FastCgiRequest::class), 'microtime');
        $time = $this->getFunctionMock($this->getNamespace(FastCgiRequest::class), 'time');

        $getcwd->expects($this->once())
               ->willReturn('/tmp');

        $context->expects($this->once())
                ->method('getRequestId')
                ->willReturn('test-request-id');

        $context->expects($this->once())
                ->method('getTraceId')
                ->willReturn('test-trace-id');

        $event->expects($this->once())
              ->method('getBody')
              ->willReturn('foo');

        $event->expects($this->once())
              ->method('getContext')
              ->willReturn($context);

        $event->expects($this->once())
              ->method('getHeaders')
              ->willReturn([]);

        $event->expects($this->once())
              ->method('getMethod')
              ->willReturn('get');

        $event->expects($this->once())
              ->method('getPath')
              ->willReturn('/');

        $event->expects($this->once())
              ->method('getProtocol')
              ->willReturn('HTTP/1.1');

        $event->expects($this->once())
              ->method('getQueryString')
              ->willReturn('');

        $event->expects($this->once())
              ->method('getSourceIp')
              ->willReturn('127.0.0.1');

        $event->expects($this->once())
              ->method('isHealthCheck')
              ->willReturn(true);

        $microtime->expects($this->once())
                  ->willReturn(1617733986.080936);

        $time->expects($this->once())
             ->willReturn(1617733986);

        $request = FastCgiRequest::createFromInvocationEvent($event, '/tmp/foo.php');

        $this->assertSame('foo', $request->getContent());
        $this->assertSame([
            'AWS_REQUEST_ID' => 'test-request-id',
            'CONTENT_LENGTH' => 3,
            'DOCUMENT_ROOT' => '/tmp',
            'GATEWAY_INTERFACE' => 'FastCGI/1.0',
            'HTTP_HOST' => 'localhost',
            'HTTP_X_AMZN_REQUEST_ID' => 'test-request-id',
            'HTTP_X_AMZN_TRACE_ID' => 'test-trace-id',
            'HTTP_X_REQUEST_ID' => 'test-request-id',
            'HTTP_X_TRACE_ID' => 'test-trace-id',
            'PATH_INFO' => '',
            'PHP_SELF' => '/foo.php',
            'QUERY_STRING' => '',
            'REMOTE_ADDR' => '127.0.0.1',
            'REMOTE_PORT' => 80,
            'REQUEST_METHOD' => 'GET',
            'REQUEST_TIME' => 1617733986,
            'REQUEST_TIME_FLOAT' => 1617733986.080936,
            'REQUEST_URI' => '/',
            'SCRIPT_FILENAME' => '/tmp/foo.php',
            'SCRIPT_NAME' => '/foo.php',
            'SERVER_ADDR' => '127.0.0.1',
            'SERVER_NAME' => 'localhost',
            'SERVER_PORT' => 80,
            'SERVER_PROTOCOL' => 'HTTP/1.1',
            'SERVER_SOFTWARE' => 'ymir',
            'YMIR_HEALTH_CHECK' => '1',
            '_X_AMZN_TRACE_ID' => 'test-trace-id',
        ], $request->getParams());
    }

    public function testCreateFromInvocationEventWithHostHeader(): void
    {
        $context = $this->getInvocationContextMock();
        $event = $this->getHttpRequestEventMock();
        $getcwd = $this->getFunctionMock($this->getNamespace(FastCgiRequest::class), 'getcwd');
        $microtime = $this->getFunctionMock($this->getNamespace(FastCgiRequest::class), 'microtime');
        $time = $this->getFunctionMock($this->getNamespace(FastCgiRequest::class), 'time');

        $getcwd->expects($this->once())
               ->willReturn('/tmp');

        $context->expects($this->once())
                ->method('getRequestId')
                ->willReturn('test-request-id');

        $context->expects($this->once())
                ->method('getTraceId')
                ->willReturn('test-trace-id');

        $event->expects($this->once())
              ->method('getBody')
              ->willReturn('foo');

        $event->expects($this->once())
              ->method('getContext')
              ->willReturn($context);

        $event->expects($this->once())
              ->method('getHeaders')
              ->willReturn(['host' => ['test.local']]);

        $event->expects($this->once())
              ->method('getMethod')
              ->willReturn('get');

        $event->expects($this->once())
              ->method('getPath')
              ->willReturn('/');

        $event->expects($this->once())
              ->method('getProtocol')
              ->willReturn('HTTP/1.1');

        $event->expects($this->once())
              ->method('getQueryString')
              ->willReturn('');

        $event->expects($this->once())
              ->method('getSourceIp')
              ->willReturn('127.0.0.1');

        $microtime->expects($this->once())
                  ->willReturn(1617733986.080936);

        $time->expects($this->once())
             ->willReturn(1617733986);

        $request = FastCgiRequest::createFromInvocationEvent($event, '/tmp/foo.php');

        $this->assertSame('foo', $request->getContent());
        $this->assertSame([
            'AWS_REQUEST_ID' => 'test-request-id',
            'CONTENT_LENGTH' => 3,
            'DOCUMENT_ROOT' => '/tmp',
            'GATEWAY_INTERFACE' => 'FastCGI/1.0',
            'HTTP_HOST' => 'test.local',
            'HTTP_X_AMZN_REQUEST_ID' => 'test-request-id',
            'HTTP_X_AMZN_TRACE_ID' => 'test-trace-id',
            'HTTP_X_REQUEST_ID' => 'test-request-id',
            'HTTP_X_TRACE_ID' => 'test-trace-id',
            'PATH_INFO' => '',
            'PHP_SELF' => '/foo.php',
            'QUERY_STRING' => '',
            'REMOTE_ADDR' => '127.0.0.1',
            'REMOTE_PORT' => 80,
            'REQUEST_METHOD' => 'GET',
            'REQUEST_TIME' => 1617733986,
            'REQUEST_TIME_FLOAT' => 1617733986.080936,
            'REQUEST_URI' => '/',
            'SCRIPT_FILENAME' => '/tmp/foo.php',
            'SCRIPT_NAME' => '/foo.php',
            'SERVER_ADDR' => '127.0.0.1',
            'SERVER_NAME' => 'test.local',
            'SERVER_PORT' => 80,
            'SERVER_PROTOCOL' => 'HTTP/1.1',
            'SERVER_SOFTWARE' => 'ymir',
            'YMIR_HEALTH_CHECK' => '0',
            '_X_AMZN_TRACE_ID' => 'test-trace-id',
        ], $request->getParams());
    }

    public function testCreateFromInvocationEventWithPathAndQueryString(): void
    {
        $context = $this->getInvocationContextMock();
        $event = $this->getHttpRequestEventMock();
        $getcwd = $this->getFunctionMock($this->getNamespace(FastCgiRequest::class), 'getcwd');
        $microtime = $this->getFunctionMock($this->getNamespace(FastCgiRequest::class), 'microtime');
        $time = $this->getFunctionMock($this->getNamespace(FastCgiRequest::class), 'time');

        $getcwd->expects($this->once())
               ->willReturn('/tmp');

        $context->expects($this->once())
                ->method('getRequestId')
                ->willReturn('test-request-id');

        $context->expects($this->once())
                ->method('getTraceId')
                ->willReturn('test-trace-id');

        $event->expects($this->once())
              ->method('getBody')
              ->willReturn('foo');

        $event->expects($this->once())
              ->method('getContext')
              ->willReturn($context);

        $event->expects($this->once())
              ->method('getHeaders')
              ->willReturn([]);

        $event->expects($this->once())
              ->method('getMethod')
              ->willReturn('get');

        $event->expects($this->once())
              ->method('getPath')
              ->willReturn('/bar');

        $event->expects($this->once())
              ->method('getProtocol')
              ->willReturn('HTTP/1.1');

        $event->expects($this->once())
              ->method('getQueryString')
              ->willReturn('test');

        $event->expects($this->once())
              ->method('getSourceIp')
              ->willReturn('127.0.0.1');

        $microtime->expects($this->once())
                  ->willReturn(1617733986.080936);

        $time->expects($this->once())
             ->willReturn(1617733986);

        $request = FastCgiRequest::createFromInvocationEvent($event, '/tmp/foo.php');

        $this->assertSame('foo', $request->getContent());
        $this->assertSame([
            'AWS_REQUEST_ID' => 'test-request-id',
            'CONTENT_LENGTH' => 3,
            'DOCUMENT_ROOT' => '/tmp',
            'GATEWAY_INTERFACE' => 'FastCGI/1.0',
            'HTTP_HOST' => 'localhost',
            'HTTP_X_AMZN_REQUEST_ID' => 'test-request-id',
            'HTTP_X_AMZN_TRACE_ID' => 'test-trace-id',
            'HTTP_X_REQUEST_ID' => 'test-request-id',
            'HTTP_X_TRACE_ID' => 'test-trace-id',
            'PATH_INFO' => '',
            'PHP_SELF' => '/foo.php/bar',
            'QUERY_STRING' => 'test',
            'REMOTE_ADDR' => '127.0.0.1',
            'REMOTE_PORT' => 80,
            'REQUEST_METHOD' => 'GET',
            'REQUEST_TIME' => 1617733986,
            'REQUEST_TIME_FLOAT' => 1617733986.080936,
            'REQUEST_URI' => '/bar?test',
            'SCRIPT_FILENAME' => '/tmp/foo.php',
            'SCRIPT_NAME' => '/foo.php',
            'SERVER_ADDR' => '127.0.0.1',
            'SERVER_NAME' => 'localhost',
            'SERVER_PORT' => 80,
            'SERVER_PROTOCOL' => 'HTTP/1.1',
            'SERVER_SOFTWARE' => 'ymir',
            'YMIR_HEALTH_CHECK' => '0',
            '_X_AMZN_TRACE_ID' => 'test-trace-id',
        ], $request->getParams());
    }

    public function testCreateFromInvocationEventWithPathInfoAndQueryString(): void
    {
        $context = $this->getInvocationContextMock();
        $event = $this->getHttpRequestEventMock();
        $getcwd = $this->getFunctionMock($this->getNamespace(FastCgiRequest::class), 'getcwd');
        $microtime = $this->getFunctionMock($this->getNamespace(FastCgiRequest::class), 'microtime');
        $time = $this->getFunctionMock($this->getNamespace(FastCgiRequest::class), 'time');

        $getcwd->expects($this->once())
               ->willReturn('/tmp');

        $context->expects($this->once())
                ->method('getRequestId')
                ->willReturn('test-request-id');

        $context->expects($this->once())
                ->method('getTraceId')
                ->willReturn('test-trace-id');

        $event->expects($this->once())
              ->method('getBody')
              ->willReturn('foo');

        $event->expects($this->once())
              ->method('getContext')
              ->willReturn($context);

        $event->expects($this->once())
              ->method('getHeaders')
              ->willReturn([]);

        $event->expects($this->once())
              ->method('getMethod')
              ->willReturn('get');

        $event->expects($this->once())
              ->method('getPath')
              ->willReturn('/foo.php/bar');

        $event->expects($this->once())
              ->method('getProtocol')
              ->willReturn('HTTP/1.1');

        $event->expects($this->once())
              ->method('getQueryString')
              ->willReturn('test');

        $event->expects($this->once())
              ->method('getSourceIp')
              ->willReturn('127.0.0.1');

        $microtime->expects($this->once())
                  ->willReturn(1617733986.080936);

        $time->expects($this->once())
             ->willReturn(1617733986);

        $request = FastCgiRequest::createFromInvocationEvent($event, '/tmp/foo.php');

        $this->assertSame('foo', $request->getContent());
        $this->assertSame([
            'AWS_REQUEST_ID' => 'test-request-id',
            'CONTENT_LENGTH' => 3,
            'DOCUMENT_ROOT' => '/tmp',
            'GATEWAY_INTERFACE' => 'FastCGI/1.0',
            'HTTP_HOST' => 'localhost',
            'HTTP_X_AMZN_REQUEST_ID' => 'test-request-id',
            'HTTP_X_AMZN_TRACE_ID' => 'test-trace-id',
            'HTTP_X_REQUEST_ID' => 'test-request-id',
            'HTTP_X_TRACE_ID' => 'test-trace-id',
            'PATH_INFO' => '/bar',
            'PHP_SELF' => '/foo.php/bar',
            'QUERY_STRING' => 'test',
            'REMOTE_ADDR' => '127.0.0.1',
            'REMOTE_PORT' => 80,
            'REQUEST_METHOD' => 'GET',
            'REQUEST_TIME' => 1617733986,
            'REQUEST_TIME_FLOAT' => 1617733986.080936,
            'REQUEST_URI' => '/foo.php/bar?test',
            'SCRIPT_FILENAME' => '/tmp/foo.php',
            'SCRIPT_NAME' => '/foo.php',
            'SERVER_ADDR' => '127.0.0.1',
            'SERVER_NAME' => 'localhost',
            'SERVER_PORT' => 80,
            'SERVER_PROTOCOL' => 'HTTP/1.1',
            'SERVER_SOFTWARE' => 'ymir',
            'YMIR_HEALTH_CHECK' => '0',
            '_X_AMZN_TRACE_ID' => 'test-trace-id',
        ], $request->getParams());
    }

    public function testCreateFromInvocationEventWithQueryString(): void
    {
        $context = $this->getInvocationContextMock();
        $event = $this->getHttpRequestEventMock();
        $getcwd = $this->getFunctionMock($this->getNamespace(FastCgiRequest::class), 'getcwd');
        $microtime = $this->getFunctionMock($this->getNamespace(FastCgiRequest::class), 'microtime');
        $time = $this->getFunctionMock($this->getNamespace(FastCgiRequest::class), 'time');

        $getcwd->expects($this->once())
               ->willReturn('/tmp');

        $context->expects($this->once())
                ->method('getRequestId')
                ->willReturn('test-request-id');

        $context->expects($this->once())
                ->method('getTraceId')
                ->willReturn('test-trace-id');

        $event->expects($this->once())
              ->method('getBody')
              ->willReturn('foo');

        $event->expects($this->once())
              ->method('getContext')
              ->willReturn($context);

        $event->expects($this->once())
              ->method('getHeaders')
              ->willReturn([]);

        $event->expects($this->once())
              ->method('getMethod')
              ->willReturn('get');

        $event->expects($this->once())
              ->method('getPath')
              ->willReturn('/');

        $event->expects($this->once())
              ->method('getProtocol')
              ->willReturn('HTTP/1.1');

        $event->expects($this->once())
              ->method('getQueryString')
              ->willReturn('test');

        $event->expects($this->once())
              ->method('getSourceIp')
              ->willReturn('127.0.0.1');

        $microtime->expects($this->once())
                  ->willReturn(1617733986.080936);

        $time->expects($this->once())
             ->willReturn(1617733986);

        $request = FastCgiRequest::createFromInvocationEvent($event, '/tmp/foo.php');

        $this->assertSame('foo', $request->getContent());
        $this->assertSame([
            'AWS_REQUEST_ID' => 'test-request-id',
            'CONTENT_LENGTH' => 3,
            'DOCUMENT_ROOT' => '/tmp',
            'GATEWAY_INTERFACE' => 'FastCGI/1.0',
            'HTTP_HOST' => 'localhost',
            'HTTP_X_AMZN_REQUEST_ID' => 'test-request-id',
            'HTTP_X_AMZN_TRACE_ID' => 'test-trace-id',
            'HTTP_X_REQUEST_ID' => 'test-request-id',
            'HTTP_X_TRACE_ID' => 'test-trace-id',
            'PATH_INFO' => '',
            'PHP_SELF' => '/foo.php',
            'QUERY_STRING' => 'test',
            'REMOTE_ADDR' => '127.0.0.1',
            'REMOTE_PORT' => 80,
            'REQUEST_METHOD' => 'GET',
            'REQUEST_TIME' => 1617733986,
            'REQUEST_TIME_FLOAT' => 1617733986.080936,
            'REQUEST_URI' => '/?test',
            'SCRIPT_FILENAME' => '/tmp/foo.php',
            'SCRIPT_NAME' => '/foo.php',
            'SERVER_ADDR' => '127.0.0.1',
            'SERVER_NAME' => 'localhost',
            'SERVER_PORT' => 80,
            'SERVER_PROTOCOL' => 'HTTP/1.1',
            'SERVER_SOFTWARE' => 'ymir',
            'YMIR_HEALTH_CHECK' => '0',
            '_X_AMZN_TRACE_ID' => 'test-trace-id',
        ], $request->getParams());
    }

    public function testCreateFromInvocationEventWithXForwardedHostHeader(): void
    {
        $context = $this->getInvocationContextMock();
        $event = $this->getHttpRequestEventMock();
        $getcwd = $this->getFunctionMock($this->getNamespace(FastCgiRequest::class), 'getcwd');
        $microtime = $this->getFunctionMock($this->getNamespace(FastCgiRequest::class), 'microtime');
        $time = $this->getFunctionMock($this->getNamespace(FastCgiRequest::class), 'time');

        $getcwd->expects($this->once())
               ->willReturn('/tmp');

        $context->expects($this->once())
                ->method('getRequestId')
                ->willReturn('test-request-id');

        $context->expects($this->once())
                ->method('getTraceId')
                ->willReturn('test-trace-id');

        $event->expects($this->once())
            ->method('getBody')
            ->willReturn('foo');

        $event->expects($this->once())
              ->method('getContext')
              ->willReturn($context);

        $event->expects($this->once())
              ->method('getForwardedHost')
              ->willReturn('test.local');

        $event->expects($this->once())
              ->method('getHeaders')
              ->willReturn(['x-forwarded-host' => ['test.local']]);

        $event->expects($this->once())
              ->method('getMethod')
              ->willReturn('get');

        $event->expects($this->once())
              ->method('getPath')
              ->willReturn('/');

        $event->expects($this->once())
              ->method('getProtocol')
              ->willReturn('HTTP/1.1');

        $event->expects($this->once())
              ->method('getQueryString')
              ->willReturn('');

        $event->expects($this->once())
              ->method('getSourceIp')
              ->willReturn('127.0.0.1');

        $microtime->expects($this->once())
                   ->willReturn(1617733986.080936);

        $time->expects($this->once())
             ->willReturn(1617733986);

        $request = FastCgiRequest::createFromInvocationEvent($event, '/tmp/foo.php');

        $this->assertSame('foo', $request->getContent());
        $this->assertSame([
            'AWS_REQUEST_ID' => 'test-request-id',
            'CONTENT_LENGTH' => 3,
            'DOCUMENT_ROOT' => '/tmp',
            'GATEWAY_INTERFACE' => 'FastCGI/1.0',
            'HTTP_HOST' => 'test.local',
            'HTTP_X_AMZN_REQUEST_ID' => 'test-request-id',
            'HTTP_X_AMZN_TRACE_ID' => 'test-trace-id',
            'HTTP_X_FORWARDED_HOST' => 'test.local',
            'HTTP_X_REQUEST_ID' => 'test-request-id',
            'HTTP_X_TRACE_ID' => 'test-trace-id',
            'PATH_INFO' => '',
            'PHP_SELF' => '/foo.php',
            'QUERY_STRING' => '',
            'REMOTE_ADDR' => '127.0.0.1',
            'REMOTE_PORT' => 80,
            'REQUEST_METHOD' => 'GET',
            'REQUEST_TIME' => 1617733986,
            'REQUEST_TIME_FLOAT' => 1617733986.080936,
            'REQUEST_URI' => '/',
            'SCRIPT_FILENAME' => '/tmp/foo.php',
            'SCRIPT_NAME' => '/foo.php',
            'SERVER_ADDR' => '127.0.0.1',
            'SERVER_NAME' => 'test.local',
            'SERVER_PORT' => 80,
            'SERVER_PROTOCOL' => 'HTTP/1.1',
            'SERVER_SOFTWARE' => 'ymir',
            'YMIR_HEALTH_CHECK' => '0',
            '_X_AMZN_TRACE_ID' => 'test-trace-id',
        ], $request->getParams());
    }

    public function testCreateFromInvocationEventWithXForwardedProto(): void
    {
        $context = $this->getInvocationContextMock();
        $event = $this->getHttpRequestEventMock();
        $getcwd = $this->getFunctionMock($this->getNamespace(FastCgiRequest::class), 'getcwd');
        $microtime = $this->getFunctionMock($this->getNamespace(FastCgiRequest::class), 'microtime');
        $time = $this->getFunctionMock($this->getNamespace(FastCgiRequest::class), 'time');

        $getcwd->expects($this->once())
               ->willReturn('/tmp');

        $context->expects($this->once())
                ->method('getRequestId')
                ->willReturn('test-request-id');

        $context->expects($this->once())
                ->method('getTraceId')
                ->willReturn('test-trace-id');

        $event->expects($this->once())
              ->method('getBody')
              ->willReturn('foo');

        $event->expects($this->once())
              ->method('getContext')
              ->willReturn($context);

        $event->expects($this->once())
              ->method('getHeaders')
              ->willReturn(['x-forwarded-proto' => ['https']]);

        $event->expects($this->once())
              ->method('getMethod')
              ->willReturn('get');

        $event->expects($this->once())
              ->method('getPath')
              ->willReturn('/');

        $event->expects($this->once())
              ->method('getProtocol')
              ->willReturn('HTTP/1.1');

        $event->expects($this->once())
              ->method('getQueryString')
              ->willReturn('');

        $event->expects($this->once())
              ->method('getSourceIp')
              ->willReturn('127.0.0.1');

        $microtime->expects($this->once())
                  ->willReturn(1617733986.080936);

        $time->expects($this->once())
             ->willReturn(1617733986);

        $request = FastCgiRequest::createFromInvocationEvent($event, '/tmp/foo.php');

        $this->assertSame('foo', $request->getContent());
        $this->assertSame([
            'AWS_REQUEST_ID' => 'test-request-id',
            'CONTENT_LENGTH' => 3,
            'DOCUMENT_ROOT' => '/tmp',
            'GATEWAY_INTERFACE' => 'FastCGI/1.0',
            'HTTPS' => 'on',
            'HTTP_HOST' => 'localhost',
            'HTTP_X_AMZN_REQUEST_ID' => 'test-request-id',
            'HTTP_X_AMZN_TRACE_ID' => 'test-trace-id',
            'HTTP_X_FORWARDED_PROTO' => 'https',
            'HTTP_X_REQUEST_ID' => 'test-request-id',
            'HTTP_X_TRACE_ID' => 'test-trace-id',
            'PATH_INFO' => '',
            'PHP_SELF' => '/foo.php',
            'QUERY_STRING' => '',
            'REMOTE_ADDR' => '127.0.0.1',
            'REMOTE_PORT' => 80,
            'REQUEST_METHOD' => 'GET',
            'REQUEST_TIME' => 1617733986,
            'REQUEST_TIME_FLOAT' => 1617733986.080936,
            'REQUEST_URI' => '/',
            'SCRIPT_FILENAME' => '/tmp/foo.php',
            'SCRIPT_NAME' => '/foo.php',
            'SERVER_ADDR' => '127.0.0.1',
            'SERVER_NAME' => 'localhost',
            'SERVER_PORT' => 80,
            'SERVER_PROTOCOL' => 'HTTP/1.1',
            'SERVER_SOFTWARE' => 'ymir',
            'YMIR_HEALTH_CHECK' => '0',
            '_X_AMZN_TRACE_ID' => 'test-trace-id',
        ], $request->getParams());
    }

    public function testGetAcceptableEncodingsWithAcceptEncodingHeader(): void
    {
        $this->assertSame(['deflate', 'gzip'], (new FastCgiRequest('', ['HTTP_ACCEPT_ENCODING' => 'Deflate, gzip']))->getAcceptableEncodings());
    }

    public function testGetAcceptableEncodingsWithoutAcceptEncodingHeader(): void
    {
        $this->assertEmpty((new FastCgiRequest())->getAcceptableEncodings());
    }

    public function testGetContent(): void
    {
        $request = new FastCgiRequest('foo', []);

        $this->assertSame('foo', $request->getContent());
    }

    public function testGetContentLengthCastsValue(): void
    {
        $request = new FastCgiRequest('', ['content_length' => '1']);

        $this->assertSame(1, $request->getContentLength());
    }

    public function testGetContentLengthDefaultValue(): void
    {
        $this->assertSame(0, (new FastCgiRequest())->getContentLength());
    }

    public function testGetContentLengthWithValue(): void
    {
        $request = new FastCgiRequest('', ['content_length' => 42]);

        $this->assertSame(42, $request->getContentLength());
    }

    public function testGetContentTypeCastsValue(): void
    {
        $request = new FastCgiRequest('', ['content_type' => 1]);

        $this->assertSame('1', $request->getContentType());
    }

    public function testGetContentTypeDefaultValue(): void
    {
        $this->assertSame('application/x-www-form-urlencoded', (new FastCgiRequest())->getContentType());
    }

    public function testGetContentTypeWithValue(): void
    {
        $request = new FastCgiRequest('', ['content_type' => 'text/html']);

        $this->assertSame('text/html', $request->getContentType());
    }

    public function testGetCustomVars(): void
    {
        $this->assertSame(['FOO' => 'bar'], (new FastCgiRequest('', ['foo' => 'bar']))->getCustomVars());
    }

    public function testGetGatewayInterfaceCastsValue(): void
    {
        $request = new FastCgiRequest('', ['gateway_interface' => 1]);

        $this->assertSame('1', $request->getGatewayInterface());
    }

    public function testGetGatewayInterfaceDefaultValue(): void
    {
        $this->assertSame('FastCGI/1.0', (new FastCgiRequest())->getGatewayInterface());
    }

    public function testGetGatewayInterfaceWithValue(): void
    {
        $request = new FastCgiRequest('', ['gateway_interface' => 'FastCGI/2.0']);

        $this->assertSame('FastCGI/2.0', $request->getGatewayInterface());
    }

    public function testGetParams(): void
    {
        $this->assertSame(['FOO' => 'bar'], (new FastCgiRequest('', ['foo' => 'bar']))->getParams());
    }

    public function testGetPassThroughCallback(): void
    {
        $this->assertSame([], (new FastCgiRequest())->getPassThroughCallbacks());
    }

    public function testGetRemoteAddressCastsValue(): void
    {
        $request = new FastCgiRequest('', ['remote_addr' => 1]);

        $this->assertSame('1', $request->getRemoteAddress());
    }

    public function testGetRemoteAddressDefaultValue(): void
    {
        $this->assertSame('192.168.0.1', (new FastCgiRequest())->getRemoteAddress());
    }

    public function testGetRemoteAddressWithValue(): void
    {
        $request = new FastCgiRequest('', ['remote_addr' => '192.168.1.1']);

        $this->assertSame('192.168.1.1', $request->getRemoteAddress());
    }

    public function testGetRemotePortCastsValue(): void
    {
        $request = new FastCgiRequest('', ['remote_port' => '1']);

        $this->assertSame(1, $request->getRemotePort());
    }

    public function testGetRemotePortDefaultValue(): void
    {
        $this->assertSame(9985, (new FastCgiRequest())->getRemotePort());
    }

    public function testGetRemotePortWithValue(): void
    {
        $request = new FastCgiRequest('', ['remote_port' => 42]);

        $this->assertSame(42, $request->getRemotePort());
    }

    public function testGetRequestMethodCastsValue(): void
    {
        $request = new FastCgiRequest('', ['request_method' => 1]);

        $this->assertSame('1', $request->getRequestMethod());
    }

    public function testGetRequestMethodDefaultValue(): void
    {
        $this->assertSame('GET', (new FastCgiRequest())->getRequestMethod());
    }

    public function testGetRequestMethodWithValue(): void
    {
        $request = new FastCgiRequest('', ['request_method' => 'post']);

        $this->assertSame('POST', $request->getRequestMethod());
    }

    public function testGetRequestUriCastsValue(): void
    {
        $request = new FastCgiRequest('', ['request_uri' => 1]);

        $this->assertSame('1', $request->getRequestUri());
    }

    public function testGetRequestUriDefaultValue(): void
    {
        $this->assertSame('', (new FastCgiRequest())->getRequestUri());
    }

    public function testGetRequestUriWithValue(): void
    {
        $request = new FastCgiRequest('', ['request_uri' => '/']);

        $this->assertSame('/', $request->getRequestUri());
    }

    public function testGetResponseCallbacks(): void
    {
        $this->assertSame([], (new FastCgiRequest())->getResponseCallbacks());
    }

    public function testGetScriptFilenameCastsValue(): void
    {
        $request = new FastCgiRequest('', ['script_filename' => 1]);

        $this->assertSame('1', $request->getScriptFilename());
    }

    public function testGetScriptFilenameDefaultValue(): void
    {
        $this->assertSame('', (new FastCgiRequest())->getScriptFilename());
    }

    public function testGetScriptFilenameWithValue(): void
    {
        $request = new FastCgiRequest('', ['script_filename' => 'index.php']);

        $this->assertSame('index.php', $request->getScriptFilename());
    }

    public function testGetServerAddressCastsValue(): void
    {
        $request = new FastCgiRequest('', ['server_addr' => 1]);

        $this->assertSame('1', $request->getServerAddress());
    }

    public function testGetServerAddressDefaultValue(): void
    {
        $this->assertSame('127.0.0.1', (new FastCgiRequest())->getServerAddress());
    }

    public function testGetServerAddressWithValue(): void
    {
        $request = new FastCgiRequest('', ['server_addr' => '127.0.1.1']);

        $this->assertSame('127.0.1.1', $request->getServerAddress());
    }

    public function testGetServerNameCastsValue(): void
    {
        $request = new FastCgiRequest('', ['server_name' => 1]);

        $this->assertSame('1', $request->getServerName());
    }

    public function testGetServerNameDefaultValue(): void
    {
        $this->assertSame('localhost', (new FastCgiRequest())->getServerName());
    }

    public function testGetServerNameWithValue(): void
    {
        $request = new FastCgiRequest('', ['server_name' => 'ymir.local']);

        $this->assertSame('ymir.local', $request->getServerName());
    }

    public function testGetServerPortCastsValue(): void
    {
        $request = new FastCgiRequest('', ['server_port' => '1']);

        $this->assertSame(1, $request->getServerPort());
    }

    public function testGetServerPortDefaultValue(): void
    {
        $this->assertSame(80, (new FastCgiRequest())->getServerPort());
    }

    public function testGetServerPortWithValue(): void
    {
        $request = new FastCgiRequest('', ['server_port' => 22]);

        $this->assertSame(22, $request->getServerPort());
    }

    public function testGetServerProtocolCastsValue(): void
    {
        $request = new FastCgiRequest('', ['server_protocol' => 1]);

        $this->assertSame('1', $request->getServerProtocol());
    }

    public function testGetServerProtocolDefaultValue(): void
    {
        $this->assertSame('HTTP/1.1', (new FastCgiRequest())->getServerProtocol());
    }

    public function testGetServerProtocolWithValue(): void
    {
        $request = new FastCgiRequest('', ['server_protocol' => 'HTTP/1.0']);

        $this->assertSame('HTTP/1.0', $request->getServerProtocol());
    }

    public function testGetServerSoftwareCastsValue(): void
    {
        $request = new FastCgiRequest('', ['server_software' => 1]);

        $this->assertSame('1', $request->getServerSoftware());
    }

    public function testGetServerSoftwareDefaultValue(): void
    {
        $this->assertSame('ymir', (new FastCgiRequest())->getServerSoftware());
    }

    public function testGetServerSoftwareWithValue(): void
    {
        $request = new FastCgiRequest('', ['server_software' => 'foo']);

        $this->assertSame('foo', $request->getServerSoftware());
    }
}
