<?php

namespace App\Twig;

use App\Entity\AdminSettings;
use Doctrine\ORM\EntityManager;
use Symfony\Component\Cache\Adapter\FilesystemAdapter;
use Symfony\Contracts\Cache\ItemInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class AppExtension extends AbstractExtension
{
    /**
     * @var EntityManager
     */
    protected $em;

    /**
     * @var string
     */
    private $rootPath;

    /**
     * @var string
     */
    private $env;

    /**
     * @param EntityManager $em
     */
    public function __construct(EntityManager $em, string $rootPath, string $env)
    {
        $this->em = $em;
        $this->rootPath = $rootPath;
        $this->env = $env;
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('asset_exists', [$this, 'asset_exists']),
            new TwigFunction('admin_settings', [$this, 'admin_settings']),
        ];
    }

    public function asset_exists(string $path)
    {
        return is_file($this->rootPath . '/public/' . $path);
    }

    public function admin_settings(string $name)
    {
        $cache = new FilesystemAdapter('AdminSettingsCache', 0, $this->rootPath . '/var/cache/' . $this->env);
        $em = $this->em;

        $value = $cache->get($name, function (ItemInterface $item) use ($name, $em) {
            $repo = $em->getRepository(AdminSettings::class);
            $data = $repo->findOneBy(['name' => $name]);

            return is_null($data) ? null : $data->getValue();
        });
        
        return $value;
    }
}