
<?php

// Function 1: Format course duration
function formatDuration($weeks) {

    return $weeks === 1
        ? "1 week"
        : $weeks . " weeks";

}


// Function 2: Get courses by level
function getCoursesByLevel($courses, $level) {

    return array_filter(
        $courses,
        fn($course) =>
            $course["category"]["Level"] === $level
    );

}


// Function 3: Get course summaries
function getCourseSummaries($courses) {

    return array_map(
        fn($course) =>
            $course["title"] . " (" .
            formatDuration((int) $course["category"]["Length"]) .
            ")",

        $courses
    );

}


// Function 4: Calculate total study weeks
function getTotalWeeks($courses) {

    return array_reduce(
        $courses,

        fn($total, $course) =>
            $total + (int) $course["category"]["Length"],

        0
    );

}

?>
