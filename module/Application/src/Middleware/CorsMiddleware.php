<?php

declare(strict_types=1);

namespace Application\Middleware;

use Laminas\Http\Response;

class CorsMiddleware
{
    /**
     * Agrega los headers CORS a la respuesta
     */
    public static function addCorsHeaders(Response $response): Response
    {
        $headers = $response->getHeaders();
        
        // Permitir origen (en producción cambia * por tu dominio específico)
        $headers->addHeaderLine('Access-Control-Allow-Origin', '*');
        
        // Métodos HTTP permitidos
        $headers->addHeaderLine('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS');
        
        // Headers permitidos
        $headers->addHeaderLine('Access-Control-Allow-Headers', 'Content-Type, Authorization, X-Requested-With');
        
        // Permitir credenciales
        $headers->addHeaderLine('Access-Control-Allow-Credentials', 'true');
        
        // Tiempo de cache para preflight
        $headers->addHeaderLine('Access-Control-Max-Age', '3600');
        
        return $response;
    }
    
    /**
     * Maneja las peticiones OPTIONS (preflight)
     */
    public static function handlePreflightRequest(): Response
    {
        $response = new Response();
        $response->setStatusCode(200);
        
        return self::addCorsHeaders($response);
    }
}