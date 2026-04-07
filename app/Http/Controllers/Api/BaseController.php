<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;

class BaseController extends Controller
{
    protected function success($data = [], string $message = 'Success', int $code = 200)
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data'    => $data,
        ], $code);
    }

    protected function created($data = [], string $message = 'Created successfully')
    {
        return $this->success($data, $message, 201);
    }

    protected function paginated($paginator, string $message = 'Success')
    {
        return response()->json([
            'success'    => true,
            'message'    => $message,
            'data'       => $paginator->items(),
            'pagination' => [
                'total'        => $paginator->total(),
                'per_page'     => $paginator->perPage(),
                'current_page' => $paginator->currentPage(),
                'last_page'    => $paginator->lastPage(),
                'from'         => $paginator->firstItem(),
                'to'           => $paginator->lastItem(),
            ],
        ]);
    }

    protected function error(string $message = 'Bad request', int $code = 400, $errors = [])
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'errors'  => $errors,
        ], $code);
    }

    protected function unauthorized(string $message = 'Unauthenticated')
    {
        return $this->error($message, 401);
    }

    protected function forbidden(string $message = 'You do not have permission to perform this action')
    {
        return $this->error($message, 403);
    }

    protected function notFound(string $message = 'Resource not found')
    {
        return $this->error($message, 404);
    }

    protected function validationError($errors = [], string $message = 'Validation failed')
    {
        return $this->error($message, 422, $errors);
    }

    protected function serverError(string $message = 'Internal server error')
    {
        return $this->error($message, 500);
    }

    protected function noContent()
    {
        return response()->json([], 204);
    }
}