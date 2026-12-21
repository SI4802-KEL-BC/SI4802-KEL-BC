# PilahKu ml-service

```
pip install -r requirements.txt
uvicorn main:app --host 127.0.0.1 --port 8001
```

Cek: buka http://127.0.0.1:8001/health
Lalu di .env Laravel: PILAHKU_AI_DRIVER=http dan PILAHKU_AI_URL=http://127.0.0.1:8001
