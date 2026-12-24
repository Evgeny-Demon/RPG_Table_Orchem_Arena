--
-- PostgreSQL database dump
--

\restrict fKR0jcjGE6JgizjFBZnpDJwIShuWzfxk1VPo58wNVqueu1RwgxIW0zgHLlTf0Zh

-- Dumped from database version 18.6
-- Dumped by pg_dump version 18.6

SET statement_timeout = 0;
SET lock_timeout = 0;
SET idle_in_transaction_session_timeout = 0;
SET transaction_timeout = 0;
SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
SELECT pg_catalog.set_config('search_path', '', false);
SET check_function_bodies = false;
SET xmloption = content;
SET client_min_messages = warning;
SET row_security = off;

--
-- Name: table_arena; Type: SCHEMA; Schema: -; Owner: -
--

CREATE SCHEMA table_arena;


SET default_tablespace = '';

SET default_table_access_method = heap;

--
-- Name: compains; Type: TABLE; Schema: table_arena; Owner: -
--

CREATE TABLE table_arena.compains (
    game_id integer CONSTRAINT compains_id_not_null NOT NULL,
    id_master integer,
    name character varying(50),
    chat text,
    game_token character varying(31),
    active_map character varying(100)
);


--
-- Name: compains_id_seq; Type: SEQUENCE; Schema: table_arena; Owner: -
--

CREATE SEQUENCE table_arena.compains_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: compains_id_seq; Type: SEQUENCE OWNED BY; Schema: table_arena; Owner: -
--

ALTER SEQUENCE table_arena.compains_id_seq OWNED BY table_arena.compains.game_id;


--
-- Name: players_rights; Type: TABLE; Schema: table_arena; Owner: -
--

CREATE TABLE table_arena.players_rights (
    player_id integer,
    player_login character varying(100),
    person_name character varying(100),
    token_move boolean,
    id integer CONSTRAINT players_rights_id_not_null1 NOT NULL,
    game_id integer NOT NULL
);


--
-- Name: players_rights_id_seq1; Type: SEQUENCE; Schema: table_arena; Owner: -
--

CREATE SEQUENCE table_arena.players_rights_id_seq1
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: players_rights_id_seq1; Type: SEQUENCE OWNED BY; Schema: table_arena; Owner: -
--

ALTER SEQUENCE table_arena.players_rights_id_seq1 OWNED BY table_arena.players_rights.id;


--
-- Name: tokens; Type: TABLE; Schema: table_arena; Owner: -
--

CREATE TABLE table_arena.tokens (
    token_id integer NOT NULL,
    game_id integer,
    token_root_id integer,
    token_name character varying(100),
    token_cordinats_y integer,
    token_cordinats_x integer,
    visibility boolean DEFAULT false,
    size character varying(5),
    master_comment text
);


--
-- Name: tokens_token_id_seq; Type: SEQUENCE; Schema: table_arena; Owner: -
--

ALTER TABLE table_arena.tokens ALTER COLUMN token_id ADD GENERATED ALWAYS AS IDENTITY (
    SEQUENCE NAME table_arena.tokens_token_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1
);


--
-- Name: users; Type: TABLE; Schema: table_arena; Owner: -
--

CREATE TABLE table_arena.users (
    id integer NOT NULL,
    login character varying(255) NOT NULL,
    password character varying(255) NOT NULL,
    token_cookie character varying(255),
    role_id integer DEFAULT 2
);


--
-- Name: users_id_seq; Type: SEQUENCE; Schema: table_arena; Owner: -
--

CREATE SEQUENCE table_arena.users_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: users_id_seq; Type: SEQUENCE OWNED BY; Schema: table_arena; Owner: -
--

ALTER SEQUENCE table_arena.users_id_seq OWNED BY table_arena.users.id;


--
-- Name: compains game_id; Type: DEFAULT; Schema: table_arena; Owner: -
--

ALTER TABLE ONLY table_arena.compains ALTER COLUMN game_id SET DEFAULT nextval('table_arena.compains_id_seq'::regclass);


--
-- Name: players_rights id; Type: DEFAULT; Schema: table_arena; Owner: -
--

ALTER TABLE ONLY table_arena.players_rights ALTER COLUMN id SET DEFAULT nextval('table_arena.players_rights_id_seq1'::regclass);


--
-- Name: users id; Type: DEFAULT; Schema: table_arena; Owner: -
--

ALTER TABLE ONLY table_arena.users ALTER COLUMN id SET DEFAULT nextval('table_arena.users_id_seq'::regclass);


--
-- Name: compains compains_pkey; Type: CONSTRAINT; Schema: table_arena; Owner: -
--

ALTER TABLE ONLY table_arena.compains
    ADD CONSTRAINT compains_pkey PRIMARY KEY (game_id);


--
-- Name: players_rights players_rights_pkey1; Type: CONSTRAINT; Schema: table_arena; Owner: -
--

ALTER TABLE ONLY table_arena.players_rights
    ADD CONSTRAINT players_rights_pkey1 PRIMARY KEY (id);


--
-- Name: tokens tokens_pkey; Type: CONSTRAINT; Schema: table_arena; Owner: -
--

ALTER TABLE ONLY table_arena.tokens
    ADD CONSTRAINT tokens_pkey PRIMARY KEY (token_id);


--
-- Name: players_rights unique_game_player; Type: CONSTRAINT; Schema: table_arena; Owner: -
--

ALTER TABLE ONLY table_arena.players_rights
    ADD CONSTRAINT unique_game_player UNIQUE (game_id, player_id);


--
-- Name: tokens unique_token_name_per_game; Type: CONSTRAINT; Schema: table_arena; Owner: -
--

ALTER TABLE ONLY table_arena.tokens
    ADD CONSTRAINT unique_token_name_per_game UNIQUE (game_id, token_name);


--
-- Name: users users_pkey; Type: CONSTRAINT; Schema: table_arena; Owner: -
--

ALTER TABLE ONLY table_arena.users
    ADD CONSTRAINT users_pkey PRIMARY KEY (id);


--
-- Name: compains compains_id_master_fkey; Type: FK CONSTRAINT; Schema: table_arena; Owner: -
--

ALTER TABLE ONLY table_arena.compains
    ADD CONSTRAINT compains_id_master_fkey FOREIGN KEY (id_master) REFERENCES table_arena.users(id);


--
-- Name: players_rights fk_player_user; Type: FK CONSTRAINT; Schema: table_arena; Owner: -
--

ALTER TABLE ONLY table_arena.players_rights
    ADD CONSTRAINT fk_player_user FOREIGN KEY (player_id) REFERENCES table_arena.users(id) ON DELETE CASCADE;


--
-- Name: players_rights players_rights_game_id_fkey1; Type: FK CONSTRAINT; Schema: table_arena; Owner: -
--

ALTER TABLE ONLY table_arena.players_rights
    ADD CONSTRAINT players_rights_game_id_fkey1 FOREIGN KEY (game_id) REFERENCES table_arena.compains(game_id) ON DELETE CASCADE;


--
-- Name: tokens tokens_game_id_fkey; Type: FK CONSTRAINT; Schema: table_arena; Owner: -
--

ALTER TABLE ONLY table_arena.tokens
    ADD CONSTRAINT tokens_game_id_fkey FOREIGN KEY (game_id) REFERENCES table_arena.compains(game_id) ON DELETE CASCADE;


--
-- Name: tokens tokens_token_root_id_fkey; Type: FK CONSTRAINT; Schema: table_arena; Owner: -
--

ALTER TABLE ONLY table_arena.tokens
    ADD CONSTRAINT tokens_token_root_id_fkey FOREIGN KEY (token_root_id) REFERENCES table_arena.users(id);


--
-- PostgreSQL database dump complete
--

\unrestrict fKR0jcjGE6JgizjFBZnpDJwIShuWzfxk1VPo58wNVqueu1RwgxIW0zgHLlTf0Zh

