CREATE KEYSPACE IF NOT EXISTS vexe_logs
WITH replication = {'class':'SimpleStrategy','replication_factor':1};
CREATE TABLE IF NOT EXISTS vexe_logs.user_activity_logs (
 user_id bigint, year_month text, event_time timestamp, event_id uuid,
 action_type text, target_id text, description text,
 PRIMARY KEY ((user_id, year_month), event_time, event_id)
) WITH CLUSTERING ORDER BY (event_time DESC, event_id ASC);
