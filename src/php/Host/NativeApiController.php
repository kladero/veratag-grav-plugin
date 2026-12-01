<?php

declare(strict_types=1);

namespace VeraTag\Grav\Host;

use Grav\Common\Grav;
use Grav\Framework\Psr7\Response;
use Grav\Plugin\Api\Controllers\AbstractApiController;
use Psr\Http\Message\{ServerRequestInterface,ResponseInterface};
use VeraTag\Grav\Backend\BackendFailure;
use VeraTag\Grav\Features\Admin\AdminQuery;
use VeraTag\Grav\Model\{DecodeError,JsonDecoder,JsonEncoder,JsonObject,PersistenceError,StorageError};

final class NativeApiController extends AbstractApiController
{
    public function dispatch(ServerRequestInterface $request): ResponseInterface
    {
        $this->requirePermission($request, 'api.veratag.manage');
        $action = null;
        try {
            $path = $request->getUri()->getPath();
            $prefix = '/veratag/';
            $offset = strrpos($path, $prefix);
            if ($offset === false) {
                throw new RequestError('Admin action not found.', 404);
            }
            $action = substr($path, $offset + strlen($prefix));
            $runtime = NativeRuntimeFactory::create(Grav::instance());
            if ($action === 'host-context' && $request->getMethod() === 'GET') {
                $user = $this->getUser($request);
                $name = $user->get('fullname');
                if (!is_string($name) || $name === '') {
                    $name = $user->get('username');
                }
                if (!is_string($name) || $name === '') {
                    throw new StorageError('Cannot resolve the authenticated administrator name.');
                }
                return $this->wrap(PublicResponse::json(200, JsonObject::of(['displayName' => $name,'assetsBaseUrl' => $runtime->site . '/user/plugins/veratag/assets/'])));
            }
            $raw = (string)$request->getBody();
            $body = $raw === '' ? JsonObject::of([]) : (new JsonDecoder())->decode($raw);
            if (!$body instanceof JsonObject) {
                throw new DecodeError('Request body must be an object.');
            }
            $params = [];
            parse_str($request->getUri()->getQuery(), $params);
            return $this->wrap($runtime->admin->dispatch($request->getMethod(), $action, $body, AdminQuery::decode($params)));
        } catch (RequestError $error) {
            return $this->error($error->status, $error->getMessage());
        } catch (DecodeError $error) {
            return $this->error(400, $error->getMessage());
        } catch (BackendFailure $error) {
            return $this->error($error->adminStatus(), $error->getMessage());
        } catch (StorageError | PersistenceError $error) {
            return $this->error($action === 'verification-file' ? 500 : 503, $error->getMessage());
        }
    }
    private function wrap(PublicResponse $response): ResponseInterface
    {
        $raw = $response->status === 200 ? ' {"data":' . $response->body . '}' : $response->body;
        return new Response($response->status, ['Content-Type' => 'application/json; charset=utf-8','Cache-Control' => 'no-store','X-Content-Type-Options' => 'nosniff'], $raw);
    }
    private function error(int $status, string $message): ResponseInterface
    {
        return $this->wrap(PublicResponse::json($status, JsonObject::of(['message' => $message,'detail' => $message,'status' => $status])));
    }
}
