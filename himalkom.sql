--
-- PostgreSQL database dump
--

\restrict q3Wp0irlj55NR5jj4naNziT3rqYG0BdKdukBIqf8ydaQ8BU9UQ1Q9kqFZ7nui5F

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

SET default_tablespace = '';

SET default_table_access_method = heap;

--
-- Name: anggaran; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.anggaran (
    id_anggaran character(4) NOT NULL,
    sumber_dana character varying(50) NOT NULL,
    biaya_rencana numeric(12,2),
    biaya_realisasi numeric(12,2) DEFAULT 0,
    id_proker character(4),
    CONSTRAINT anggaran_biaya_realisasi_check CHECK ((biaya_realisasi >= (0)::numeric)),
    CONSTRAINT anggaran_biaya_rencana_check CHECK ((biaya_rencana >= (0)::numeric))
);


ALTER TABLE public.anggaran OWNER TO postgres;

--
-- Name: aset; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.aset (
    id_aset character(4) NOT NULL,
    nama_aset character varying(100) NOT NULL,
    jumlah integer,
    status_aset character varying(15),
    id_divisi character(4),
    CONSTRAINT aset_jumlah_check CHECK ((jumlah > 0)),
    CONSTRAINT aset_status_aset_check CHECK (((status_aset)::text = ANY (ARRAY[('Sedia'::character varying)::text, ('Tidak Sedia'::character varying)::text])))
);


ALTER TABLE public.aset OWNER TO postgres;

--
-- Name: divisi; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.divisi (
    id_divisi character(4) NOT NULL,
    nama_divisi character varying(50) NOT NULL
);


ALTER TABLE public.divisi OWNER TO postgres;

--
-- Name: pengurus; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.pengurus (
    id_pengurus character(4) NOT NULL,
    nama_pengurus character varying(100) NOT NULL,
    nim character varying(15) NOT NULL,
    jabatan character varying(50) NOT NULL,
    id_divisi character(4),
    CONSTRAINT pengurus_nim_check CHECK ((((nim)::text ~~ 'M%'::text) AND (char_length((nim)::text) = 11)))
);


ALTER TABLE public.pengurus OWNER TO postgres;

--
-- Name: proker; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.proker (
    id_proker character(4) NOT NULL,
    nama_proker character varying(100) NOT NULL,
    status_pelaksanaan character varying(15) DEFAULT 'Belum'::character varying NOT NULL,
    jenis_proker character varying(15),
    id_divisi character(4),
    CONSTRAINT proker_jenis_proker_check CHECK (((jenis_proker)::text = ANY ((ARRAY['Mega'::character varying, 'Divisi'::character varying])::text[]))),
    CONSTRAINT proker_status_pelaksanaan_check CHECK (((status_pelaksanaan)::text = ANY ((ARRAY['Sedang'::character varying, 'Selesai'::character varying, 'Belum'::character varying])::text[])))
);


ALTER TABLE public.proker OWNER TO postgres;

--
-- Name: surat; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.surat (
    no_surat character varying(50) NOT NULL,
    tanggal_dibuat date,
    perihal character varying(255) NOT NULL,
    status_approval character varying(5) DEFAULT 'No'::character varying,
    jenis_surat character varying(10),
    id_divisi character(4),
    CONSTRAINT surat_jenis_surat_check CHECK (((jenis_surat)::text = ANY ((ARRAY['Keluar'::character varying, 'Masuk'::character varying])::text[]))),
    CONSTRAINT surat_status_approval_check CHECK (((status_approval)::text = ANY ((ARRAY['Acc'::character varying, 'No'::character varying])::text[])))
);


ALTER TABLE public.surat OWNER TO postgres;

--
-- Name: transaksi; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.transaksi (
    id_transaksi character(4) NOT NULL,
    tanggal_transaksi date NOT NULL,
    jml_transaksi numeric(12,2) NOT NULL,
    penerima character varying(100) NOT NULL,
    pengirim character varying(100) NOT NULL,
    id_anggaran character(4)
);


ALTER TABLE public.transaksi OWNER TO postgres;

--
-- Data for Name: anggaran; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.anggaran (id_anggaran, sumber_dana, biaya_rencana, biaya_realisasi, id_proker) FROM stdin;
A001	Merch	2000000.00	1300000.00	PR01
A002	Sponsor	13000000.00	10000000.00	PR01
A003	Danus	300000.00	250000.00	PR08
A004	Sponsor	5000000.00	3000000.00	PR12
A005	Sponsor (I-NIGHT)	3000000.00	3500000.00	PR13
\.


--
-- Data for Name: aset; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.aset (id_aset, nama_aset, jumlah, status_aset, id_divisi) FROM stdin;
AS01	Buku Kas	1	Sedia	D001
AS02	Kamera	2	Sedia	D003
AS03	Raket	5	Sedia	D008
AS04	Speaker	2	Tidak Sedia	D005
AS05	Kamera	1	Sedia	D005
\.


--
-- Data for Name: divisi; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.divisi (id_divisi, nama_divisi) FROM stdin;
D001	Badan Pengurus Harian
D002	Badan Pengawas
D003	Kreatif
D004	Internal
D005	Eksternal
D008	Talent dan Sport
\.


--
-- Data for Name: pengurus; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.pengurus (id_pengurus, nama_pengurus, nim, jabatan, id_divisi) FROM stdin;
P001	Keming	M0403241012	Ketua	D001
P002	Lana	M0403241013	Sekretaris Umum	D001
P004	Faber	M0403241015	Anggota Divisi	D004
P005	Arif	M0403251059	Anggota Divisi	D004
P006	Faris	M0403251141	Managing Director	D003
\.


--
-- Data for Name: proker; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.proker (id_proker, nama_proker, status_pelaksanaan, jenis_proker, id_divisi) FROM stdin;
PR12	CPSC 2026	Selesai	Mega	D001
PR08	COPM & CODM	Sedang	Divisi	D003
PR11	Syntax	Sedang	Divisi	D003
PR13	I-NIGHT	Sedang	Mega	D001
PR01	IT Today	Selesai	Mega	D001
\.


--
-- Data for Name: surat; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.surat (no_surat, tanggal_dibuat, perihal, status_approval, jenis_surat, id_divisi) FROM stdin;
026/HKOM/XI/2026	2026-12-08	Kerja Sama	Acc	Keluar	D005
001/HKOM/XI/2026	2026-12-24	Surat Izin	No	Keluar	D002
013/HKOM/XI/2026	2026-12-07	Undangan Rapat	No	Keluar	D002
002/HKOM/XI/2026	2026-12-16	Undangan I-NIGHT	Acc	Keluar	D001
009/HKOM/XI/2026	2026-12-11	Undangan Musyawarah Kerja	No	Keluar	D002
\.


--
-- Data for Name: transaksi; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.transaksi (id_transaksi, tanggal_transaksi, jml_transaksi, penerima, pengirim, id_anggaran) FROM stdin;
T001	2026-07-02	1300000.00	Dinda	Nim	A001
T002	2026-08-26	10000000.00	Bara	Kem	A002
T003	2026-08-08	250000.00	Juno	Ray	A003
T004	2026-12-02	3000000.00	Alak	Ima	A004
T005	2026-12-07	3500000.00	Fahri	Intel	A005
\.


--
-- Name: anggaran anggaran_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.anggaran
    ADD CONSTRAINT anggaran_pkey PRIMARY KEY (id_anggaran);


--
-- Name: aset aset_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.aset
    ADD CONSTRAINT aset_pkey PRIMARY KEY (id_aset);


--
-- Name: divisi divisi_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.divisi
    ADD CONSTRAINT divisi_pkey PRIMARY KEY (id_divisi);


--
-- Name: pengurus pengurus_nim_key; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pengurus
    ADD CONSTRAINT pengurus_nim_key UNIQUE (nim);


--
-- Name: pengurus pengurus_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pengurus
    ADD CONSTRAINT pengurus_pkey PRIMARY KEY (id_pengurus);


--
-- Name: proker proker_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.proker
    ADD CONSTRAINT proker_pkey PRIMARY KEY (id_proker);


--
-- Name: surat surat_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.surat
    ADD CONSTRAINT surat_pkey PRIMARY KEY (no_surat);


--
-- Name: transaksi transaksi_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.transaksi
    ADD CONSTRAINT transaksi_pkey PRIMARY KEY (id_transaksi);


--
-- Name: anggaran anggaran_id_proker_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.anggaran
    ADD CONSTRAINT anggaran_id_proker_fkey FOREIGN KEY (id_proker) REFERENCES public.proker(id_proker);


--
-- Name: aset aset_id_divisi_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.aset
    ADD CONSTRAINT aset_id_divisi_fkey FOREIGN KEY (id_divisi) REFERENCES public.divisi(id_divisi);


--
-- Name: pengurus pengurus_id_divisi_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pengurus
    ADD CONSTRAINT pengurus_id_divisi_fkey FOREIGN KEY (id_divisi) REFERENCES public.divisi(id_divisi);


--
-- Name: proker proker_id_divisi_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.proker
    ADD CONSTRAINT proker_id_divisi_fkey FOREIGN KEY (id_divisi) REFERENCES public.divisi(id_divisi);


--
-- Name: surat surat_id_divisi_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.surat
    ADD CONSTRAINT surat_id_divisi_fkey FOREIGN KEY (id_divisi) REFERENCES public.divisi(id_divisi);


--
-- Name: transaksi transaksi_id_anggaran_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.transaksi
    ADD CONSTRAINT transaksi_id_anggaran_fkey FOREIGN KEY (id_anggaran) REFERENCES public.anggaran(id_anggaran);


--
-- PostgreSQL database dump complete
--

\unrestrict q3Wp0irlj55NR5jj4naNziT3rqYG0BdKdukBIqf8ydaQ8BU9UQ1Q9kqFZ7nui5F

