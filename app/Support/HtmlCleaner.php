<?php

namespace App\Support;

use HTMLPurifier;
use HTMLPurifier_Config;

class HtmlCleaner
{
    private $purifier;

    public function clean(string $html): string
    {
        // The editor stores videos as <oembed>; pages need a real player.
        $html = preg_replace_callback('#<figure class="media">\s*<oembed url="([^"]+)"></oembed>\s*</figure>#i', function ($m) {
            $src = Video::embedUrl(html_entity_decode($m[1]));

            return $src ? '<iframe class="video" width="760" height="428" src="' . e($src) . '"></iframe>' : '';
        }, $html);

        $html = $this->purifier()->purify($html);

        // The page itself has the only H1.
        return preg_replace('#<(/?)h1\b#i', '<$1h2', $html);
    }

    private function purifier(): HTMLPurifier
    {
        if ($this->purifier) {
            return $this->purifier;
        }

        $config = HTMLPurifier_Config::createDefault();
        $config->set('Cache.DefinitionImpl', null);
        $config->set('HTML.Allowed', 'h1,h2[id],h3[id],h4,p,br,strong,b,em,i,u,s,sub,sup,ul,ol[start],li,blockquote,hr,a[href|title|rel|target],img[src|alt|width|height],table,thead,tbody,tr,th[colspan|rowspan],td[colspan|rowspan],figure[class],figcaption,iframe[src|width|height|class],code,pre');
        $config->set('Attr.EnableID', true);
        $config->set('Attr.AllowedFrameTargets', ['_blank']);
        $config->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true, 'tel' => true]);
        $config->set('HTML.SafeIframe', true);
        $config->set('URI.SafeIframeRegexp', '#^https://(www\.youtube-nocookie\.com/embed/|player\.vimeo\.com/video/)#');
        $config->set('HTML.DefinitionID', 'stambros');
        $config->set('HTML.DefinitionRev', 1);
        if ($definition = $config->maybeGetRawHTMLDefinition()) {
            $definition->addElement('figure', 'Block', 'Flow', 'Common');
            $definition->addElement('figcaption', 'Block', 'Flow', 'Common');
        }

        return $this->purifier = new HTMLPurifier($config);
    }
}
