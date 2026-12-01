<?php

declare(strict_types=1);

namespace VeraTag\Grav\Model;

final readonly class PullSnapshot
{
    /**
     * @param list<Configuration> $configurations
     * @param list<Placement> $placements
     * @param list<TextTemplate> $textTemplates
     * @param list<SnapshotPage> $pages
     */
    public function __construct(
        public ChannelDetails $channelDetails,
        public array $configurations,
        public array $placements,
        public array $textTemplates,
        public array $pages,
    ) {
    }

    public function countRegisteredContentItems(): int
    {
        return array_sum(array_map(static fn (SnapshotPage $page): int => count($page->content), $this->pages));
    }

    public function countConfiguredContentItems(): int
    {
        $count = 0;
        foreach ($this->pages as $page) {
            foreach ($page->content as $item) {
                if ($item->configurationRef !== null) {
                    $count++;
                }
            }
        }
        return $count;
    }
}
