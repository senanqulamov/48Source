<?php

namespace Tests\Feature;

use Tests\TestCase;

class MotionTest extends TestCase
{
    public function test_the_motion_layer_is_served_and_respects_reduced_motion(): void
    {
        $js = file_get_contents(public_path('js/ui.js'));
        $css = file_get_contents(public_path('css/extra.css'));

        foreach (["matchMedia('(prefers-reduced-motion: reduce)')", "hook('morph.added'", "hook('morph.updating'", "hook('commit'", "'--ox'", '.tabs,.seg'] as $part) {
            $this->assertStringContainsString($part, $js);
        }
        foreach (['.tabs.mo::before', '.seg.mo::before', '@keyframes mgrow', 'html.theming', 'transform-origin:var(--ox'] as $part) {
            $this->assertStringContainsString($part, $css);
        }
        // Every animated part has a calm version for people who asked for less motion.
        $this->assertMatchesRegularExpression('/@media \(prefers-reduced-motion:reduce\)\{\.modal,\.drawer[^}]*animation:none/', $css);
    }
}
