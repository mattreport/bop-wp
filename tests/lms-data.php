<?php // wp eval-file: two courses (one free with 2 lessons, one with a paid plan) and a membership. Prints IDs as JSON.
$out = array();
foreach ( array( 'free' => 'Throwing 101', 'paid' => 'Glaze chemistry' ) as $key => $title ) {
	$c = new LLMS_Course( 'new', array( 'post_title' => $title, 'post_status' => 'publish', 'post_content' => 'About ' . $title, 'post_excerpt' => 'Learn ' . $title . '.' ) );
	$section = new LLMS_Section( 'new', array( 'post_title' => 'Start here', 'post_status' => 'publish' ) );
	$section->set( 'parent_course', $c->get( 'id' ) ); $section->set( 'order', 1 );
	$out[ $key ] = (int) $c->get( 'id' );
	foreach ( array( 'Centering', 'Pulling walls' ) as $i => $l ) {
		$lesson = new LLMS_Lesson( 'new', array( 'post_title' => $l, 'post_status' => 'publish', 'post_content' => "How to: $l" ) );
		$lesson->set( 'parent_course', $c->get( 'id' ) ); $lesson->set( 'parent_section', $section->get( 'id' ) ); $lesson->set( 'order', $i + 1 );
		$out[ $key . '_lessons' ][] = (int) $lesson->get( 'id' );
	}
}
$plan = new LLMS_Access_Plan( 'new', array( 'post_title' => 'Buy', 'post_status' => 'publish' ) );
$plan->set( 'product_id', $out['paid'] ); $plan->set( 'is_free', 'no' ); $plan->set( 'price', 50 ); $plan->set( 'visibility', 'visible' ); $plan->set( 'frequency', 0 );
$free = new LLMS_Access_Plan( 'new', array( 'post_title' => 'Free', 'post_status' => 'publish' ) );
$free->set( 'product_id', $out['free'] ); $free->set( 'is_free', 'yes' ); $free->set( 'visibility', 'visible' ); $free->set( 'price', 0 );
$m = new LLMS_Membership( 'new', array( 'post_title' => 'Kiln Club', 'post_status' => 'publish' ) );
$out['membership'] = (int) $m->get( 'id' );
echo wp_json_encode( $out );
