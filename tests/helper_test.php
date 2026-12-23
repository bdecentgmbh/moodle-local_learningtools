<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace local_learningtools;

/**
 * Tool colours in the drawer and their contrast checks.
 *
 * @package   local_learningtools
 * @copyright 2026, bdecent gmbh bdecent.de
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class helper_test extends \advanced_testcase {
    /**
     * Colours are parsed and compared as WCAG defines it.
     *
     * @covers \local_learningtools\helper::parse_colour
     * @covers \local_learningtools\helper::contrast
     */
    public function test_parse_and_contrast(): void {
        $this->assertSame([255, 255, 255], helper::parse_colour('#fff'));
        $this->assertSame([52, 58, 64], helper::parse_colour('343a40'));
        $this->assertNull(helper::parse_colour('red'));
        $this->assertEqualsWithDelta(21.0, helper::contrast([0, 0, 0], [255, 255, 255]), 0.01);
        $this->assertEqualsWithDelta(1.0, helper::contrast([52, 58, 64], [52, 58, 64]), 0.01);
    }

    /**
     * The pill uses the tool's colours only where they contrast enough.
     *
     * @covers \local_learningtools\helper::get_tool_colour_style
     */
    public function test_tool_colour_style(): void {
        $this->resetAfterTest();
        $tool = new \ltool_bookmarks\bookmarks();

        // The default dark colour: outline in light mode only (it is the dark drawer's own colour), white on it.
        set_config('bookmarksiconbackcolor', '#343a40', 'ltool_bookmarks');
        set_config('bookmarksiconcolor', '#ffffff', 'ltool_bookmarks');
        $style = helper::get_tool_colour_style('bookmarks', $tool);
        $this->assertStringContainsString('--lt-tool-accent-light: #343a40', $style);
        $this->assertStringNotContainsString('--lt-tool-accent-dark', $style);
        $this->assertStringContainsString('--lt-tool-on: #ffffff', $style);

        // A light yellow: too light on white, fine on dark; white text on it is unreadable, so black.
        set_config('bookmarksiconbackcolor', '#ffeb3b', 'ltool_bookmarks');
        $style = helper::get_tool_colour_style('bookmarks', $tool);
        $this->assertStringNotContainsString('--lt-tool-accent-light', $style);
        $this->assertStringContainsString('--lt-tool-accent-dark: #ffeb3b', $style);
        $this->assertStringContainsString('--lt-tool-on: #000000', $style);
        $this->assertStringContainsString('--lt-tool-fill: #ffeb3b', $style);

        // A colour that is not hexadecimal: theme colours.
        set_config('bookmarksiconbackcolor', 'rebeccapurple', 'ltool_bookmarks');
        $this->assertSame('', helper::get_tool_colour_style('bookmarks', $tool));
    }
}
