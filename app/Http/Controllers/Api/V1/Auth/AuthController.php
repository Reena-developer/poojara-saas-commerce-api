<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Api\BaseController;
use App\Http\Requests\Api\V1\Auth\LoginRequest;
use App\Http\Requests\Api\V1\Auth\RegisterRequest;
use App\Http\Resources\Api\V1\UserResource;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends BaseController
{
    public function __construct(
        private readonly AuthService $authService
    ) {}

    /**
     * @OA\Post(
     *     path="/api/v1/auth/register",
     *     tags={"Auth"},
     *     summary="Register a new user",
     *     operationId="authRegister",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name","email","password","password_confirmation","role"},
     *             @OA\Property(property="name",                  type="string",  example="Jane Doe"),
     *             @OA\Property(property="email",                 type="string",  format="email", example="jane@example.com"),
     *             @OA\Property(property="password",              type="string",  format="password", example="Test@1234"),
     *             @OA\Property(property="password_confirmation", type="string",  format="password", example="Test@1234"),
     *             @OA\Property(property="role",                  type="string",  enum={"customer","merchant"}, example="customer"),
     *             @OA\Property(property="phone",                 type="string",  example="+91 98765 43210"),
     *             @OA\Property(property="business_name",         type="string",  example="My Store")
     *         )
     *     ),
     *     @OA\Response(response=201, description="Registration successful",
     *         @OA\JsonContent(ref="#/components/schemas/AuthResponse")),
     *     @OA\Response(response=422, description="Validation failed",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $result  = $this->authService->register($request->validated());
        $message = $result['user']->isMerchant()
            ? 'Merchant registered. Awaiting admin approval.'
            : 'Registration successful.';

        return $this->created([
            'user'  => new UserResource($result['user']->load('tenant')),
            'token' => $result['token'],
        ], $message);
    }

    /**
     * @OA\Post(
     *     path="/api/v1/auth/login",
     *     tags={"Auth"},
     *     summary="Login",
     *     operationId="authLogin",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"email","password"},
     *             @OA\Property(property="email",    type="string", format="email", example="admin@example.com"),
     *             @OA\Property(property="password", type="string", format="password", example="Admin@1234")
     *         )
     *     ),
     *     @OA\Response(response=200, description="Login successful",
     *         @OA\JsonContent(ref="#/components/schemas/AuthResponse")),
     *     @OA\Response(response=401, description="Invalid credentials",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validation failed",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $result = $this->authService->login($request->only('email', 'password'));

        if (! $result) {
            return $this->error('Invalid credentials.', 401);
        }

        return $this->success([
            'user'  => new UserResource($result['user']->load('tenant')),
            'token' => $result['token'],
        ], 'Login successful.');
    }

    /**
     * @OA\Post(
     *     path="/api/v1/auth/logout",
     *     tags={"Auth"},
     *     summary="Logout",
     *     operationId="authLogout",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(response=200, description="Logged out",
     *         @OA\JsonContent(ref="#/components/schemas/SuccessResponse")),
     *     @OA\Response(response=401, description="Unauthenticated",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();
        return $this->success([], 'Logged out successfully.');
    }

    /**
     * @OA\Get(
     *     path="/api/v1/auth/me",
     *     tags={"Auth"},
     *     summary="Get authenticated user",
     *     operationId="authMe",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(response=200, description="User profile",
     *         @OA\JsonContent(ref="#/components/schemas/AuthResponse")),
     *     @OA\Response(response=401, description="Unauthenticated",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function me(Request $request): JsonResponse
    {
        return $this->success([
            'user' => new UserResource($request->user()->load('tenant')),
        ]);
    }
}