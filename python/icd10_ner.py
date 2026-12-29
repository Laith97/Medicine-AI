#!/usr/bin/env python3
"""
ICD-10 NER Model Training Script

Trains a BioBERT token-classification model for ICD-10 extraction.
Usage: python icd10_ner.py --input normalized_icd10_data.csv --output ./models/icd10_ner
"""

import argparse
import json
import sys


def run_training(input_csv: str, output_dir: str, model_name: str = "dmis-lab/biobert-base-cased-v1.1"):
    try:
        import pandas as pd
        import torch
        from sklearn.model_selection import train_test_split
        from torch.utils.data import Dataset
        from transformers import (
            AutoModelForTokenClassification,
            AutoTokenizer,
            Trainer,
            TrainingArguments,
        )
    except ImportError as exc:
        raise RuntimeError(f"Required training dependency is not installed: {exc.name}") from exc

    class NERDataset(Dataset):
        def __init__(self, texts, labels, tokenizer, max_len=512):
            self.texts = texts
            self.labels = labels
            self.tokenizer = tokenizer
            self.max_len = max_len

        def __len__(self):
            return len(self.texts)

        def __getitem__(self, idx):
            encoding = self.tokenizer(
                str(self.texts[idx]),
                truncation=True,
                padding="max_length",
                max_length=self.max_len,
                return_tensors="pt",
            )
            # Placeholder BIO alignment; replace with token-level labels before production training.
            label_ids = [0] * self.max_len
            return {
                "input_ids": encoding["input_ids"].flatten(),
                "attention_mask": encoding["attention_mask"].flatten(),
                "labels": torch.tensor(label_ids, dtype=torch.long),
            }

    data = pd.read_csv(input_csv)
    if "text" not in data.columns or "labels" not in data.columns:
        raise ValueError("Input CSV must contain 'text' and 'labels' columns")
    if len(data) < 2:
        raise ValueError("Need at least 2 rows to train")

    train_texts, val_texts, train_labels, val_labels = train_test_split(
        data["text"], data["labels"], test_size=0.2, random_state=42
    )

    tokenizer = AutoTokenizer.from_pretrained(model_name)
    model = AutoModelForTokenClassification.from_pretrained(model_name, num_labels=3)

    train_dataset = NERDataset(train_texts.tolist(), train_labels.tolist(), tokenizer)
    val_dataset = NERDataset(val_texts.tolist(), val_labels.tolist(), tokenizer)

    training_args = TrainingArguments(
        output_dir="./results/icd10_ner",
        num_train_epochs=3,
        per_device_train_batch_size=8,
        per_device_eval_batch_size=8,
        warmup_steps=500,
        weight_decay=0.01,
        logging_dir="./logs",
        logging_steps=10,
        eval_strategy="epoch",
        save_strategy="epoch",
        load_best_model_at_end=True,
    )

    trainer = Trainer(
        model=model,
        args=training_args,
        train_dataset=train_dataset,
        eval_dataset=val_dataset,
    )
    trainer.train()
    trainer.save_model(output_dir)
    tokenizer.save_pretrained(output_dir)
    return {"status": "success", "samples": int(len(data)), "output_dir": output_dir}


def main(argv=None):
    parser = argparse.ArgumentParser(description="Train ICD-10 NER model")
    parser.add_argument("--input", default="normalized_icd10_data.csv")
    parser.add_argument("--output", default="./models/icd10_ner")
    parser.add_argument("--model", default="dmis-lab/biobert-base-cased-v1.1")
    args = parser.parse_args(argv)
    try:
        result = run_training(args.input, args.output, args.model)
        print(json.dumps(result))
    except Exception as exc:
        print(json.dumps({"status": "error", "error": str(exc)}))
        sys.exit(1)


if __name__ == "__main__":
    main()
