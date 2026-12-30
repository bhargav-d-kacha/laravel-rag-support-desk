-- Tests use their own database, so they never touch development data.
CREATE DATABASE IF NOT EXISTS rag_document_qa_testing;
GRANT ALL PRIVILEGES ON rag_document_qa_testing.* TO 'rag'@'%';
