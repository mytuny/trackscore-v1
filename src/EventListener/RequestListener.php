<?php

namespace App\EventListener;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Twig\Environment;

class RequestListener
{
    private $maintenanceFile;
    private $twig;

    public function __construct($maintenanceFile, Environment $twig)
    {
        $this->maintenanceFile = $maintenanceFile;
        $this->twig = $twig;
    }

    public function onKernelRequest(RequestEvent $event)
    {
        if (!file_exists($this->maintenanceFile)) {
            return;
        }

        $event->setResponse(
            new Response(
                $this->twig->render('static/maintenance.html.twig'),
                Response::HTTP_SERVICE_UNAVAILABLE
            )
        );

        $event->stopPropagation();
    }
}
