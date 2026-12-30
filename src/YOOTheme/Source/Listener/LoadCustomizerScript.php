<?php

namespace Joomla\Plugin\System\YooSWJProjects\YOOTheme\Source\Listener;

use Joomla\CMS\Uri\Uri;
use YOOtheme\Metadata;

/**
 * Loads the SWJProjects item picker into the YOOtheme customizer
 * (@see \YOOtheme\Theme\Listener\LoadCustomizerScript for the core scripts).
 */
class LoadCustomizerScript
{
    public function __construct(protected Metadata $metadata)
    {
    }

    public function handle(): void
    {
        if (!$script = static::findScript()) {
            return;
        }

        $base = Uri::getInstance()->toString(['scheme', 'host', 'port']).Uri::root(true);

        $this->metadata->set('script:customizer.swjprojects-projects-picker', [
            'src' => $base.'/media/plg_system_yooswjprojects/js/'.$script,
            'defer' => true,
        ]);
    }

    /**
     * Joomla upgrades can leave older bundles in media/js. Use the installed asset registry.
     */
    protected static function findScript(string $directory = JPATH_ROOT.'/media/plg_system_yooswjprojects'): ?string
    {
        $registry = $directory.'/joomla.asset.json';
        if (!is_file($registry)) {
            return null;
        }

        $data = json_decode(file_get_contents($registry), true);
        foreach ($data['assets'] ?? [] as $asset) {
            if (($asset['name'] ?? '') !== 'plg_system_yooswjprojects.projects-picker') {
                continue;
            }

            $name = pathinfo($asset['uri'], PATHINFO_FILENAME);
            foreach (['.min.js', '.js'] as $suffix) {
                $file = $directory.'/js/'.$name.$suffix;
                if (is_file($file)) {
                    return basename($file).'?v='.filemtime($file);
                }
            }
        }

        return null;
    }
}
