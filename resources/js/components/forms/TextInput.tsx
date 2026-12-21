import classNames from "classnames";
import { TooltipHelper } from "components/view";
import { useMemo } from "react";
import type { FC, ReactNode } from "react";
import { Form } from "react-bootstrap";
import { useFormContext, Controller } from "react-hook-form";
import { IMaskInput, type IMaskInputProps } from "react-imask";

type Mask = IMaskInputProps<HTMLInputElement>["mask"];

type TextInputProps = {
  label?: string;
  placeholder?: string;
  name: string;
  type?: string;
  isRequired?: boolean;
  mask?: Mask;
  description?: ReactNode;
};

export const TextInput: FC<TextInputProps> = ({ label, isRequired, name, mask, description, ...rest }) => {
  const {
    formState: { errors },
    register,
    control,
  } = useFormContext();

  const error = useMemo(() => {
    return errors[name];
  }, [errors, name]);

  return (
    <Form.Group className="position-relative">
      {label && (
        <Form.Label className="text-muted text-uppercase fs-6" htmlFor={name}>
          {label}
          {isRequired ? <strong className="text-danger">&nbsp;*</strong> : null}
          {description && <TooltipHelper description={description} />}
        </Form.Label>
      )}
      {mask ? (
        <Controller
          name={name}
          control={control}
          render={({ field }) => (
            <IMaskInput
              mask={mask}
              id={name}
              name={field.name}
              value={field.value ?? ""}
              onAccept={(value) => field.onChange(value)}
              onBlur={field.onBlur}
              inputRef={field.ref}
              className={classNames("form-control", {
                "is-invalid": !!error,
              })}
              placeholder={rest.placeholder}
            />
          )}
        />
      ) : (
        <Form.Control
          // className="text-primary fw-semibold"
          id={name}
          {...rest}
          {...register(name)}
          name={name}
          isInvalid={!!error}
        />
      )}
      {/* <Form.Text id="basic-addon3">
        <div>Exactement 10 ans {"=>"} 10</div>
        <div>Moins de 10 ans &nbsp;&nbsp;&nbsp;{"=>"} -10</div>
        <div>Plus de 10 ans {"=>"} +10</div>
      </Form.Text> */}
      <Form.Control.Feedback type="invalid">{error?.message?.toString()}</Form.Control.Feedback>
    </Form.Group>
  );
};
