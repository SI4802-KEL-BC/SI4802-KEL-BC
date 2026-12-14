# PilahKu ml-service: POST /identifikasi (field 'foto') -> {"label": str, "skor": float}
import io, os
from fastapi import FastAPI, File, UploadFile, HTTPException
from PIL import Image
from ultralytics import YOLO

MODEL_PATH = os.environ.get("MODEL_PATH", os.path.join(os.path.dirname(__file__), "pilahku_sampah_cls.pt"))
IMGSZ = int(os.environ.get("IMGSZ", 224))
model = YOLO(MODEL_PATH)
app = FastAPI(title="PilahKu ml-service")


@app.get("/health")
def health():
    return {"status": "ok", "labels": list(model.names.values())}


@app.post("/identifikasi")
async def identifikasi(foto: UploadFile = File(...)):
    try:
        gambar = Image.open(io.BytesIO(await foto.read())).convert("RGB")
    except Exception:
        raise HTTPException(status_code=422, detail="File bukan gambar yang valid")
    r = model.predict(gambar, imgsz=IMGSZ, verbose=False)[0]
    return {"label": model.names[int(r.probs.top1)], "skor": round(float(r.probs.top1conf), 4)}
