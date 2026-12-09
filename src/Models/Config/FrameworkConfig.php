<?php

declare(strict_types=1);

namespace Qase\PhpCommons\Models\Config;

/**
 * Opt-in reporter behaviours that change what a test framework's own data turns into.
 * All are off by default, so enabling one never changes results for those who did not ask for it.
 */
class FrameworkConfig
{
    public bool $tagsFromGroups = false;
    public bool $incompleteAsSkipped = false;
    public bool $attachFailureArtifacts = false;

    public function getTagsFromGroups(): bool
    {
        return $this->tagsFromGroups;
    }

    public function setTagsFromGroups(bool $tagsFromGroups): void
    {
        $this->tagsFromGroups = $tagsFromGroups;
    }

    public function getIncompleteAsSkipped(): bool
    {
        return $this->incompleteAsSkipped;
    }

    public function setIncompleteAsSkipped(bool $incompleteAsSkipped): void
    {
        $this->incompleteAsSkipped = $incompleteAsSkipped;
    }

    public function getAttachFailureArtifacts(): bool
    {
        return $this->attachFailureArtifacts;
    }

    public function setAttachFailureArtifacts(bool $attachFailureArtifacts): void
    {
        $this->attachFailureArtifacts = $attachFailureArtifacts;
    }
}
