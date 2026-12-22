<?php
/**
 * LifterLMS, when it's active: courses inside the community.
 *
 * - Every published course gets its own discussion space, for the people who take it and for moderators (who may open one is
 *   decided in inc/course-spaces.php).
 * - Lessons and course pages link to the discussion. A post started from a lesson links back to it, and finishing a course
 *   offers to tell the others.
 * - "Courses" in the community lists the member's courses with their progress, and the courses they can start.
 * - Chosen LifterLMS memberships count as the paid level (Community → Settings).
 *
 * Course and lesson pages themselves stay LifterLMS's and the theme's.
 *
 * @package buddy-ol-pal
 */

defined( 'ABSPATH' ) || exit;

/* ---------- Course spaces ---------- */

/**
 * The "Course discussions" category that holds the course spaces, created when missing.
 *
 * @return int Forum ID.
 */
function bopal_board_courses_category() {
	$id = (int) get_option( 'bopal_board_courses_forum' );
	if ( $id && bbp_get_forum_post_type() === get_post_type( $id ) && 'trash' !== get_post_status( $id ) ) {
		return $id;
	}
	$id = bbp_insert_forum(
		array(
			'post_title'   => __( 'Course discussions', 'buddy-ol-pal' ),
			'post_content' => __( 'One space per course. Ask questions about a lesson and share what you built.', 'buddy-ol-pal' ),
			'post_status'  => bbp_get_private_status_id(),
			'menu_order'   => 100,
		),
		array( 'forum_type' => 'category' )
	);
	update_option( 'bopal_board_courses_forum', (int) $id, false );
	return (int) $id;
}

/**
 * The discussion space for a course, or 0.
 *
 * @param int $course_id Course.
 */
function bopal_course_forum_id( $course_id ) {
	$id = (int) get_post_meta( $course_id, '_bopal_forum_id', true );
	return $id && bbp_get_forum_post_type() === get_post_type( $id ) && 'trash' !== get_post_status( $id ) ? $id : 0;
}

/**
 * Creates a published course's discussion space, or keeps its title and order in step with the course.
 *
 * @param WP_Post $course Course.
 * @return int Forum ID.
 */
function bopal_board_sync_course( $course ) {
	$id = bopal_course_forum_id( $course->ID );
	if ( $id ) {
		if ( get_post_field( 'post_title', $id ) !== $course->post_title ) {
			wp_update_post( array( 'ID' => $id, 'post_title' => $course->post_title ) );
		}
		return $id;
	}
	$id = (int) bbp_insert_forum(
		array(
			'post_parent'  => bopal_board_courses_category(),
			'post_title'   => $course->post_title,
			'post_content' => wp_strip_all_tags( get_the_excerpt( $course ) ),
			'post_status'  => bbp_get_private_status_id(),
			'menu_order'   => (int) $course->menu_order,
		)
	);
	if ( $id ) {
		update_post_meta( $course->ID, '_bopal_forum_id', $id );
		update_post_meta( $id, '_bopal_course_id', $course->ID );
	}
	return $id;
}

/**
 * Gives every published course a space and refreshes bbPress's list of private spaces.
 */
function bopal_board_sync_courses() {
	$courses = get_posts( array( 'post_type' => 'course', 'post_status' => 'publish', 'posts_per_page' => -1, 'orderby' => 'menu_order date', 'order' => 'ASC' ) );
	foreach ( $courses as $course ) {
		bopal_board_sync_course( $course );
	}
	bbp_repair_forum_visibility();
}

// Once, when the community and LifterLMS first run together: courses that already exist get their space. Late enough for
// both plugins' post types to exist.
add_action(
	'init',
	function () {
		if ( ! get_option( 'bopal_courses_synced' ) ) {
			update_option( 'bopal_courses_synced', 1 );
			bopal_board_sync_courses();
		}
	},
	30
);

add_action(
	'save_post_course',
	function ( $course_id, $course ) {
		if ( 'publish' === $course->post_status && ! wp_is_post_revision( $course_id ) ) {
			bopal_board_sync_course( $course );
			bbp_repair_forum_visibility();
		}
	},
	20,
	2
);

/**
 * How far the current member is in a course, in percent, or null when they don't take it.
 *
 * @param int $course_id Course.
 */
function bopal_course_progress( $course_id ) {
	return in_array( (int) $course_id, bopal_member_courses(), true ) ? (int) llms_get_student()->get_progress( $course_id, 'course' ) : null;
}

/* ---------- Free courses ---------- */

/**
 * Whether anyone can enroll in a course for free: no access plans, or only free ones.
 *
 * @param int $course_id Course.
 */
function bopal_course_is_free( $course_id ) {
	$product = new LLMS_Product( $course_id );
	return count( $product->get_access_plans() ) === count( $product->get_access_plans( true ) );
}

/**
 * Published courses anyone can start for free, by title.
 *
 * @return WP_Post[]
 */
function bopal_free_courses() {
	$courses = get_posts( array( 'post_type' => 'course', 'post_status' => 'publish', 'posts_per_page' => 100, 'orderby' => 'title', 'order' => 'ASC' ) );
	return array_values( array_filter( $courses, fn( $c ) => bopal_course_is_free( $c->ID ) ) );
}

/**
 * Enrolls a member in a free course. Returns false for courses that aren't free.
 *
 * @param int $user_id   User.
 * @param int $course_id Course.
 */
function bopal_enroll_free( $user_id, $course_id ) {
	if ( 'course' !== get_post_type( $course_id ) || 'publish' !== get_post_status( $course_id ) || ! bopal_course_is_free( $course_id ) ) {
		return false;
	}
	return llms_is_user_enrolled( $user_id, $course_id ) || llms_enroll_student( $user_id, $course_id, 'bopal_join' );
}

/* ---------- The Courses page, inside the community ---------- */

/**
 * The Courses page's address.
 */
function bopal_my_courses_url() {
	return get_option( 'permalink_structure' ) ? trailingslashit( bopal_board_url() ) . 'courses/' : add_query_arg( 'bopal_courses', 1, bopal_board_url() );
}

/**
 * LifterLMS's course catalog, or '' when its page is missing.
 */
function bopal_catalog_url() {
	$id = (int) llms_get_page_id( 'courses' );
	return $id > 0 && 'publish' === get_post_status( $id ) ? (string) get_permalink( $id ) : '';
}

// A view of the board home, like the Library, so the board's log-in check applies.
add_filter( 'query_vars', fn( $vars ) => array_merge( $vars, array( 'bopal_courses' ) ) );
add_action( 'init', fn() => add_rewrite_rule( '^' . preg_quote( bbp_get_root_slug(), '#' ) . '/courses/?$', 'index.php?post_type=' . bbp_get_forum_post_type() . '&bopal_courses=1', 'top' ), 30 );
add_filter( 'bopal_page', fn( $page ) => 'board' === $page && bbp_is_forum_archive() && get_query_var( 'bopal_courses' ) ? 'courses' : $page );
add_filter( 'document_title_parts', fn( $parts ) => 'courses' === bopal_page() ? array_merge( $parts, array( 'title' => __( 'Courses', 'buddy-ol-pal' ) ) ) : $parts, 99 );

add_filter(
	'bopal_account_menu_items',
	function ( $items ) {
		array_splice( $items, 1, 0, array( array( 'key' => 'courses', 'title' => __( 'Your courses', 'buddy-ol-pal' ), 'url' => bopal_my_courses_url(), 'current' => 'courses' === bopal_page() ) ) );
		return $items;
	}
);
add_action(
	'bopal_appbar_links',
	function () {
		printf( '<a class="bopal-appbar__link" href="%1$s"%2$s>%3$s</a>', esc_url( bopal_my_courses_url() ), 'courses' === bopal_page() ? ' aria-current="page"' : '', esc_html__( 'Courses', 'buddy-ol-pal' ) );
	}
);

// Orders, certificates and grades stay on LifterLMS's own dashboard.
add_action(
	'bopal_account_links',
	function () {
		$id = (int) llms_get_page_id( 'myaccount' );
		if ( $id > 0 && 'publish' === get_post_status( $id ) ) {
			printf( '<a href="%1$s">%2$s</a>', esc_url( get_permalink( $id ) ), esc_html__( 'Orders and certificates', 'buddy-ol-pal' ) );
		}
	}
);

// Someone who joined with a course goes to its next lesson after the welcome step.
add_filter(
	'bopal_welcome_next',
	function ( $next, $user_id ) {
		$courses = bopal_member_courses( $user_id );
		if ( ! $courses ) {
			return $next;
		}
		$lesson = llms_get_student( $user_id )->get_next_lesson( $courses[0] );
		return array(
			'url'   => get_permalink( $lesson ? $lesson : $courses[0] ),
			'label' => __( 'Start the course', 'buddy-ol-pal' ),
			/* translators: %s: course title */
			'note'  => sprintf( __( 'You’re in: %s is ready.', 'buddy-ol-pal' ), get_the_title( $courses[0] ) ),
		);
	},
	10,
	2
);

/* ---------- The paid level ---------- */

add_filter(
	'bopal_is_paid',
	function ( $paid, $user_id ) {
		foreach ( $paid ? array() : (array) bopal_setting( 'paid_memberships' ) as $membership ) {
			if ( llms_is_user_enrolled( $user_id, (int) $membership ) ) {
				return true;
			}
		}
		return $paid;
	},
	10,
	2
);
add_filter(
	'bopal_upgrade_url',
	function ( $url ) {
		foreach ( (array) bopal_setting( 'paid_memberships' ) as $membership ) {
			if ( '' === $url && 'publish' === get_post_status( (int) $membership ) ) {
				$url = (string) get_permalink( (int) $membership );
			}
		}
		return $url;
	}
);

/* ---------- Posts about a lesson ---------- */

/**
 * The lesson a post is about, when it was started from a lesson.
 *
 * @param int $topic_id Topic.
 * @return WP_Post|null
 */
function bopal_board_topic_lesson( $topic_id ) {
	$lesson = get_post( (int) get_post_meta( $topic_id, '_bopal_lesson_id', true ) );
	return $lesson && 'lesson' === $lesson->post_type && 'publish' === $lesson->post_status ? $lesson : null;
}

/**
 * The lesson being asked about in the composer (?bopal_lesson=ID), when it belongs to the space's course.
 *
 * @param int $forum_id Space.
 * @return WP_Post|null
 */
function bopal_board_requested_lesson( $forum_id ) {
	$lesson = get_post( absint( $_REQUEST['bopal_lesson'] ?? 0 ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- prefills a form.
	if ( ! $lesson || 'lesson' !== $lesson->post_type ) {
		return null;
	}
	$course = (int) llms_get_post( $lesson )->get( 'parent_course' );
	return $course && bopal_course_forum_id( $course ) === (int) $forum_id ? $lesson : null;
}

// The composer opened from a lesson starts with the lesson's title and carries the lesson along.
add_filter(
	'bbp_get_form_topic_title',
	function ( $title ) {
		$lesson = '' === $title && bbp_is_single_forum() ? bopal_board_requested_lesson( bbp_get_forum_id() ) : null;
		return $lesson ? $lesson->post_title . ': ' : $title;
	}
);
add_action(
	'bbp_theme_before_topic_form_submit_button',
	function () {
		$lesson = bbp_is_single_forum() ? bopal_board_requested_lesson( bbp_get_forum_id() ) : null;
		if ( $lesson ) {
			printf( '<input type="hidden" name="bopal_lesson" value="%d">', (int) $lesson->ID );
		}
	}
);
add_action(
	'bbp_new_topic',
	function ( $topic_id, $forum_id ) {
		$lesson = bopal_board_requested_lesson( $forum_id );
		if ( $lesson ) {
			update_post_meta( $topic_id, '_bopal_lesson_id', $lesson->ID );
		}
	},
	10,
	2
);

/* ---------- Finishing a course ---------- */

/**
 * The course a post announces as finished, or 0 for other posts.
 *
 * @param int $topic_id Topic.
 */
function bopal_board_topic_completion( $topic_id ) {
	return (int) get_post_meta( $topic_id, '_bopal_completed_course', true );
}

/**
 * The course whose "I finished" post the composer is drafting (?bopal_finished=ID): the space's course, finished by the
 * member, and not shared yet.
 *
 * @param int $forum_id Space.
 */
function bopal_board_requested_completion( $forum_id ) {
	$course_id = absint( $_REQUEST['bopal_finished'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- prefills a form.
	return $course_id && bopal_course_forum_id( $course_id ) === (int) $forum_id && bopal_board_can_share_completion( $course_id ) ? $course_id : 0;
}

/**
 * Whether the member finished a course and hasn't shared it or said no thanks (user meta bopal_completion_posts maps
 * course ID to the post, or 'no').
 *
 * @param int $course_id Course.
 */
function bopal_board_can_share_completion( $course_id ) {
	$user = get_current_user_id();
	$done = (array) get_user_meta( $user, 'bopal_completion_posts', true );
	return $user && bopal_course_forum_id( $course_id ) && llms_is_complete( $user, $course_id, 'course' ) && empty( $done[ $course_id ] );
}

/**
 * Records that the member shared their finished course (post ID) or declined ('no').
 *
 * @param int        $user_id   Member.
 * @param int        $course_id Course.
 * @param int|string $value     Post ID or 'no'.
 */
function bopal_board_set_completion( $user_id, $course_id, $value ) {
	$done               = array_filter( (array) get_user_meta( $user_id, 'bopal_completion_posts', true ) );
	$done[ $course_id ] = $value;
	update_user_meta( $user_id, 'bopal_completion_posts', $done );
}

// Nothing posts on its own: finishing a course shows a card (below) that opens the course space's composer with a
// message filled in. The member edits it or posts it as is, and the post gets the "Finished the course" chip.
add_filter(
	'bbp_get_form_topic_title',
	function ( $title ) {
		$course = '' === $title && bbp_is_single_forum() ? bopal_board_requested_completion( bbp_get_forum_id() ) : 0;
		/* translators: %s: course title */
		return $course ? sprintf( __( 'I finished %s', 'buddy-ol-pal' ), get_the_title( $course ) ) : $title;
	}
);
add_filter(
	'bbp_get_form_topic_content',
	function ( $content ) {
		$course = '' === $content && bbp_is_single_forum() ? bopal_board_requested_completion( bbp_get_forum_id() ) : 0;
		if ( ! $course ) {
			return $content;
		}
		$lessons = count( llms_get_post( $course )->get_lessons( 'ids' ) );
		/* translators: %d: number of lessons */
		return sprintf( _n( 'All %d lesson done! The first thing I’m putting into practice: ', 'All %d lessons done! The first thing I’m putting into practice: ', $lessons, 'buddy-ol-pal' ), $lessons );
	}
);
add_action(
	'bbp_theme_before_topic_form_submit_button',
	function () {
		$course = bbp_is_single_forum() ? bopal_board_requested_completion( bbp_get_forum_id() ) : 0;
		if ( $course ) {
			printf( '<input type="hidden" name="bopal_finished" value="%d">', (int) $course );
		}
	}
);
add_action(
	'bbp_new_topic',
	function ( $topic_id, $forum_id, $anonymous, $author ) {
		$course = bopal_board_requested_completion( $forum_id );
		if ( $course ) {
			update_post_meta( $topic_id, '_bopal_completed_course', $course );
			bopal_board_set_completion( (int) $author, $course, $topic_id );
		}
	},
	10,
	4
);

/**
 * The "You finished" card: share it in the course space, or not now. Shown on the course's lessons and course page
 * until the member does either.
 *
 * @param int $course_id Course.
 */
function bopal_board_completion_card( $course_id ) {
	if ( ! bopal_board_can_share_completion( $course_id ) ) {
		return '';
	}
	return sprintf(
		'<aside class="bopal-discuss bopal-discuss--done"><div class="bopal-discuss__text"><strong>%1$s</strong><span>%2$s</span></div><div class="bopal-discuss__actions"><a class="wp-element-button" href="%3$s">%4$s</a><a class="bopal-discuss__more" href="%5$s">%6$s</a></div></aside>',
		/* translators: %s: course title */
		esc_html( sprintf( __( '🎓 You finished %s', 'buddy-ol-pal' ), get_the_title( $course_id ) ) ),
		esc_html__( 'Tell the others taking this course? We’ll start the post for you, and you can change it before it goes up.', 'buddy-ol-pal' ),
		esc_url( add_query_arg( 'bopal_finished', $course_id, bbp_get_forum_permalink( bopal_course_forum_id( $course_id ) ) ) . '#new-post' ),
		esc_html__( 'Share it', 'buddy-ol-pal' ),
		esc_url( wp_nonce_url( add_query_arg( array( 'action' => 'bopal_skip_completion', 'course' => $course_id ), admin_url( 'admin-post.php' ) ), 'bopal_skip_completion' ) ),
		esc_html__( 'Not now', 'buddy-ol-pal' )
	);
}

add_action(
	'admin_post_bopal_skip_completion',
	function () {
		check_admin_referer( 'bopal_skip_completion' );
		$course = absint( $_GET['course'] ?? 0 );
		if ( bopal_board_can_share_completion( $course ) ) {
			bopal_board_set_completion( get_current_user_id(), $course, 'no' );
		}
		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : get_permalink( $course ) );
		exit;
	}
);

// The card on the course's lessons (above "Ask about this lesson"), right after the last one is marked complete.
add_action(
	'lifterlms_single_lesson_after_summary',
	function () {
		if ( is_user_logged_in() && ! doing_filter( 'get_the_excerpt' ) ) {
			$lesson = llms_get_post( get_the_ID() );
			echo $lesson ? bopal_board_completion_card( (int) $lesson->get( 'parent_course' ) ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the helper.
		}
	},
	14
);

// End of each lesson: ask about it in the course's space.
add_action(
	'lifterlms_single_lesson_after_summary',
	function () {
		// Not in excerpts: lessons without one get a summary built from this output.
		if ( ! is_user_logged_in() || doing_filter( 'get_the_excerpt' ) ) {
			return;
		}
		$lesson   = llms_get_post( get_the_ID() );
		$forum_id = $lesson ? bopal_open_course_space( (int) $lesson->get( 'parent_course' ) ) : 0;
		if ( ! $forum_id ) {
			return;
		}
		$asked = new WP_Query( array( 'post_type' => bbp_get_topic_post_type(), 'post_status' => bbp_get_public_topic_statuses(), 'meta_key' => '_bopal_lesson_id', 'meta_value' => get_the_ID(), 'fields' => 'ids', 'posts_per_page' => 1 ) ); // phpcs:ignore WordPress.DB.SlowDBQuery -- one indexed key.
		printf(
			'<aside class="bopal-discuss"><div class="bopal-discuss__text"><strong>%1$s</strong><span>%2$s</span></div><div class="bopal-discuss__actions"><a class="wp-element-button" href="%3$s">%4$s</a><a class="bopal-discuss__more" href="%5$s">%6$s</a></div></aside>',
			esc_html__( 'Stuck, or want to share what you built?', 'buddy-ol-pal' ),
			esc_html(
				$asked->found_posts
					/* translators: %d: number of posts */
					? sprintf( _n( '%d member post about this lesson in the course discussion.', '%d member posts about this lesson in the course discussion.', $asked->found_posts, 'buddy-ol-pal' ), $asked->found_posts )
					: __( 'Ask other members taking this course. Your post links back to this lesson.', 'buddy-ol-pal' )
			),
			esc_url( add_query_arg( 'bopal_lesson', get_the_ID(), bbp_get_forum_permalink( $forum_id ) ) . '#new-post' ),
			esc_html__( 'Ask about this lesson', 'buddy-ol-pal' ),
			esc_url( bbp_get_forum_permalink( $forum_id ) ),
			esc_html__( 'Course discussion', 'buddy-ol-pal' )
		);
	},
	15
);

/**
 * A course's space, or 0 when the current member can't open it.
 *
 * @param int $course_id Course.
 */
function bopal_open_course_space( $course_id ) {
	$forum = bopal_course_forum_id( $course_id );
	return $forum && is_user_logged_in() && ! in_array( $forum, bopal_closed_course_spaces( get_current_user_id() ), true ) ? $forum : 0;
}

// Course page: the way to its discussion, above the lessons.
add_action(
	'lifterlms_single_course_after_summary',
	function () {
		$forum_id = doing_filter( 'get_the_excerpt' ) ? 0 : bopal_open_course_space( (int) get_the_ID() );
		if ( ! $forum_id ) {
			return;
		}
		$count = bbp_get_forum_topic_count( $forum_id, true, true );
		echo bopal_board_completion_card( get_the_ID() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the helper.
		printf(
			'<p class="bopal-discuss-link"><a href="%1$s">%2$s</a> <span>%3$s</span></p>',
			esc_url( bbp_get_forum_permalink( $forum_id ) ),
			esc_html__( 'Join the course discussion', 'buddy-ol-pal' ),
			/* translators: %d: number of posts */
			esc_html( sprintf( _n( '%d post', '%d posts', $count, 'buddy-ol-pal' ), $count ) )
		);
	},
	80
);

add_action(
	'wp_enqueue_scripts',
	function () {
		if ( is_user_logged_in() && is_singular( array( 'course', 'lesson' ) ) ) {
			wp_enqueue_style( 'bopal-community' );
		}
	}
);

/* ---------- On the board ---------- */

// "Lesson: …" and "Finished the course" on posts.
add_action(
	'bopal_topic_chips',
	function ( $topic_id ) {
		$lesson = bopal_board_topic_lesson( $topic_id );
		if ( bopal_board_topic_completion( $topic_id ) ) {
			printf( '<span class="bopal-chip bopal-chip--done">%s</span>', esc_html__( 'Finished the course', 'buddy-ol-pal' ) );
		} elseif ( $lesson ) {
			printf( '<a class="bopal-chip bopal-chip--lesson" href="%1$s">%2$s: %3$s</a>', esc_url( get_permalink( $lesson ) ), esc_html__( 'Lesson', 'buddy-ol-pal' ), esc_html( $lesson->post_title ) );
		}
	}
);
add_filter( 'bopal_composer_open', fn( $open ) => $open || ( bbp_is_single_forum() && ( bopal_board_requested_lesson( bbp_get_forum_id() ) || bopal_board_requested_completion( bbp_get_forum_id() ) ) ) );
add_action(
	'bopal_composer_notice',
	function () {
		$lesson = bbp_is_single_forum() ? bopal_board_requested_lesson( bbp_get_forum_id() ) : null;
		if ( $lesson ) {
			/* translators: %s: lesson title */
			printf( '<p class="bopal-sheet__quote">%s</p>', wp_kses( sprintf( __( 'Asking about the lesson %s', 'buddy-ol-pal' ), '<strong>' . esc_html( $lesson->post_title ) . '</strong>' ), array( 'strong' => array() ) ) );
		}
	}
);
