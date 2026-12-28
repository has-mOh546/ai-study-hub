import json
import os
import random
import sys
import time
from pathlib import Path
from typing import Literal

import pymupdf
from google import genai
from google.genai import types
from pydantic import BaseModel, Field

sys.stdout.reconfigure(encoding="utf-8")


class Flashcard(BaseModel):
    question: str = Field(description="سؤال قصير وواضح للمراجعة")
    answer: str = Field(description="إجابة مختصرة ودقيقة")


class QuizQuestion(BaseModel):
    question: str = Field(description="سؤال اختيار من متعدد")
    option_a: str
    option_b: str
    option_c: str
    option_d: str
    correct_option: Literal["a", "b", "c", "d"]


class LectureAnalysis(BaseModel):
    summary: str = Field(description="ملخص واضح ومنظم للمحاضرة باللغة العربية")
    flashcards: list[Flashcard] = Field(description="5 بطاقات مراجعة")
    quizzes: list[QuizQuestion] = Field(description="5 أسئلة اختيار من متعدد")


def load_api_key() -> str:
    env_path = Path(__file__).resolve().parent.parent / ".env"
    if env_path.exists():
        for line in env_path.read_text(encoding="utf-8-sig").splitlines():
            line = line.strip()
            if line.startswith("GEMINI_API_KEY="):
                return line.split("=", 1)[1].strip().strip('"').strip("'")
    return os.environ.get("GEMINI_API_KEY", "")


def extract_pdf_text(pdf_path: str) -> str:
    doc = pymupdf.open(pdf_path)
    try:
        return "\n".join(page.get_text("text") for page in doc).strip()
    finally:
        doc.close()


def main() -> None:
    if len(sys.argv) < 2:
        print(json.dumps({"error": "يرجى تمرير مسار ملف PDF."}, ensure_ascii=False))
        sys.exit(1)

    pdf_path = sys.argv[1]
    if not Path(pdf_path).exists():
        print(json.dumps({"error": "ملف PDF غير موجود."}, ensure_ascii=False))
        sys.exit(1)

    api_key = load_api_key()
    if not api_key:
        print(json.dumps({"error": "مفتاح GEMINI_API_KEY غير موجود في ملف .env."}, ensure_ascii=False))
        sys.exit(1)

    lecture_text = extract_pdf_text(pdf_path)
    if not lecture_text:
        print(json.dumps({"error": "تعذّر استخراج نص من ملف PDF (قد يكون صوراً ممسوحة ضوئياً)."}, ensure_ascii=False))
        sys.exit(1)

    prompt = (
        "حلّل نص المحاضرة الجامعية التالي، ثم أنشئ باللغة العربية:\n"
        "1. ملخصاً واضحاً ومنظماً يغطي الأفكار الرئيسية.\n"
        "2. 5 بطاقات مراجعة (سؤال وجواب).\n"
        "3. 5 أسئلة اختيار من متعدد بأربعة خيارات وتحديد الحرف الصحيح (a أو b أو c أو d).\n\n"
        f"نص المحاضرة:\n{lecture_text[:80000]}"
    )

    client = genai.Client(
        api_key=api_key,
        http_options=types.HttpOptions(
            timeout=45000,
            retry_options=types.HttpRetryOptions(attempts=1),
        ),
    )

    models_to_try = [
        ("gemini-3.5-flash-lite", "minimal"),
        ("gemini-3.6-flash", "minimal"),
        ("gemini-3.1-flash-lite", "minimal"),
        ("gemini-helium", "low"),
        ("gemini-3.8-flash", None),
    ]

    errors = []
    deadline = time.monotonic() + 120

    for index, (model_name, thinking_level) in enumerate(models_to_try):
        if time.monotonic() >= deadline:
            errors.append("تجاوز الحد الزمني الإجمالي للمحاولات")
            break
        try:
            kwargs = {
                "model": model_name,
                "input": prompt,
                "response_format": {
                    "type": "text",
                    "mime_type": "application/json",
                    "schema": LectureAnalysis.model_json_schema(),
                },
            }
            if thinking_level is not None:
                kwargs["generation_config"] = {"thinking_level": thinking_level}

            interaction = client.interactions.create(**kwargs)
            analysis = LectureAnalysis.model_validate_json(interaction.output_text)
            print(json.dumps(analysis.model_dump(), ensure_ascii=False))
            return
        except Exception as e:
            errors.append(f"{model_name}: {e}")
            err_text = str(e).lower()
            is_retryable = any(
                key in err_text
                for key in ("503", "service_unavailable", "unavailable", "429", "timed out", "timeout", "504")
            )
            if not is_retryable:
                break
            if index < len(models_to_try) - 1 and time.monotonic() < deadline:
                time.sleep(random.uniform(1.0, 2.5))

    print(json.dumps({"error": " | ".join(errors)}, ensure_ascii=False))
    sys.exit(1)


if __name__ == "__main__":
    main()
