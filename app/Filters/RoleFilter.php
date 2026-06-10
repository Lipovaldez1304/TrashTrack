<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class RoleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();

        if (!$session->get('logged_in')) {
            return redirect()->to('/login')->with('error', 'Please log in first.');
        }

        if ($arguments) {
            $requiredRole = $arguments[0];
            $userRole     = $session->get('role');

            if ($userRole !== $requiredRole) {
                if ($userRole === 'admin') return redirect()->to('/admin');
                if ($userRole === 'driver') return redirect()->to('/driver');
                return redirect()->to('/');
            }
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // nothing
    }
}
