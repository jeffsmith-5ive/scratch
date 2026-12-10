SELECT 
    u.id,
    u.name,
    u.email,
    u.role,
    u.location,
    u.member_since,
    COALESCE(kp.points, 0) AS krewe_points,
    COALESCE(kp.current_rank, 'Freshman Liming') AS current_rank,
    COALESCE(kp.tier, 'Road Crew') AS tier,
    u.created_at
FROM users u
LEFT JOIN krewe_profiles kp ON u.id = kp.user_id
ORDER BY u.created_at DESC;

SELECT
		pid,
		usename,
		datname,
		client_addr::text,
		application_name,
		state,
		wait_event_type,
		wait_event,
		EXTRACT(EPOCH FROM (now() - COALESCE(query_start, backend_start)))::float * 1000 AS duration,
		query
	FROM pg_stat_activity
	WHERE pid <> pg_backend_pid()
	ORDER BY state ASC


	